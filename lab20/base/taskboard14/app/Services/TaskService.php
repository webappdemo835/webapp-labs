<?php

namespace App\Services;

use App\Exceptions\DuplicateTaskTitle;
use App\Exceptions\InvalidStatusTransition;
use App\Exceptions\InvalidTaskTitle;
use App\Models\Project;
use App\Models\Task;
use App\Notifications\Notifier;
use App\Repositories\TaskRepository;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use RuntimeException;
use Throwable;

/**
 * กฎธุรกิจของงานทั้งหมดอยู่ที่นี่ (หน้าเว็บและ API เรียกตัวเดียวกัน)
 * - ไม่ตรวจสิทธิ์ (คำขอ HTTP ตรวจด้วย Policy ที่ route ก่อนถึง Controller ผู้เรียกจากช่องทางอื่น
 *   เช่น tinker หรือคำสั่ง artisan ต้องตรวจสิทธิ์เอง) และไม่รู้จัก HTTP
 * - ไม่เขียน SQL เอง (ผ่าน TaskRepository) แต่การอ่าน $task->assignee ของ Eloquent อาจ query เพิ่ม
 * - moveTo() ตรวจกฎกับค่าที่อ่านมา คำขอพร้อมกัน 2 คำขอที่อ่านสถานะเดิมเดียวกันอาจผ่านทั้งคู่
 *   (ระบบจริงใช้ล็อกแถวหรือ UPDATE ที่มีเงื่อนไขสถานะเดิม — นอกขอบเขตการบ้านนี้)
 * - ลำดับต่อการเปลี่ยน 1 ครั้ง: บันทึก → ล้างแคช % → แจ้งเตือน (ล้างแคชหรือแจ้งเตือนล้มไม่ทำให้สถานะย้อน)
 * - ใช้แคชที่ฉีดเข้ามาเท่านั้น (ไม่ใช้ facade Cache::) เพื่อให้เทสต์ PHPUnit ล้วนรันได้
 */
final class TaskService
{
    private const PROGRESS_TTL = 600; // วินาที

    public function __construct(
        private TaskRepository $tasks,
        private Notifier $notifier,
        private CacheRepository $cache,
    ) {}

    /**
     * @param  array{project_id: int, title: string, assignee_id?: ?int, due_date?: ?string}  $data
     *
     * @throws InvalidTaskTitle|DuplicateTaskTitle
     */
    public function create(array $data): Task
    {
        $projectId = (int) $data['project_id'];
        $title = $this->cleanTitle($data['title'] ?? '');

        if ($this->tasks->titleExists($projectId, $title)) {
            throw new DuplicateTaskTitle($title);
        }

        $task = $this->tasks->create([
            'project_id' => $projectId,
            'title' => $title,
            'assignee_id' => $data['assignee_id'] ?? null,
            'due_date' => $data['due_date'] ?? null,
        ]);

        $this->forgetProgress($projectId);

        return $task;
    }

    /**
     * แก้งาน: title, assignee_id, due_date และ status (ถ้ามี) — project_id แก้ไม่ได้
     * status ที่ต่างจากเดิมตรวจก่อนฟิลด์อื่น ผิดกฎ = ไม่บันทึกอะไรเลย
     *
     * @throws InvalidStatusTransition|InvalidTaskTitle|DuplicateTaskTitle
     */
    public function update(Task $task, array $data): Task
    {
        $statusChanged = false;
        if (array_key_exists('status', $data) && $data['status'] !== $task->status) {
            $task->moveTo((string) $data['status']);
            $statusChanged = true;
        }

        if (array_key_exists('title', $data)) {
            $title = $this->cleanTitle($data['title']);
            if ($this->tasks->titleExists($task->project_id, $title, $task->id)) {
                throw new DuplicateTaskTitle($title);
            }
            $task->title = $title;
        }

        if (array_key_exists('assignee_id', $data)) {
            $task->assignee_id = $data['assignee_id'];
            if ($task->isDirty('assignee_id')) {
                $task->unsetRelation('assignee'); // ผู้รับผิดชอบคนใหม่ อย่าใช้ object ของคนเดิมที่โหลดไว้
            }
        }

        if (array_key_exists('due_date', $data)) {
            $task->due_date = $data['due_date'];
            if ($task->isDirty('due_date')) {
                $task->due_reminded_at = null; // วันกำหนดใหม่ → เตือนใหม่ได้
            }
        }

        $this->tasks->save($task);

        if ($statusChanged) {
            $this->forgetProgress($task->project_id);
            $this->notifyStatusChanged($task);
        }

        return $task;
    }

    /** @throws InvalidStatusTransition */
    public function changeStatus(Task $task, string $to): Task
    {
        $task->moveTo($to);
        $this->tasks->save($task);

        $this->forgetProgress($task->project_id);
        $this->notifyStatusChanged($task);

        return $task;
    }

    public function delete(Task $task): void
    {
        $projectId = $task->project_id;
        $this->tasks->delete($task);
        $this->forgetProgress($projectId);
    }

    /** ความคืบหน้า % = round(100 × done ÷ ทั้งหมด) โปรเจกต์ไม่มีงาน = 0 (แคช 600 วินาที) */
    public function progressOf(Project $project): int
    {
        return $this->cache->remember(
            $this->progressKey($project->id),
            self::PROGRESS_TTL,
            function () use ($project): int {
                $counts = $this->tasks->statusCounts($project->id);
                $total = array_sum($counts);

                return $total === 0 ? 0 : (int) round(100 * $counts['done'] / $total);
            },
        );
    }

    /** ตัดเฉพาะ space, tab, CR, LF หัวท้าย แล้วต้องไม่ว่างและยาวไม่เกิน 100 ตัวอักษร */
    private function cleanTitle(mixed $title): string
    {
        $title = trim((string) $title, " \t\r\n");

        if ($title === '') {
            throw new InvalidTaskTitle('ชื่องานต้องไม่ว่าง');
        }
        if (mb_strlen($title) > 100) {
            throw new InvalidTaskTitle('ชื่องานยาวเกิน 100 ตัวอักษร');
        }

        return $title;
    }

    private function progressKey(int $projectId): string
    {
        return "project:{$projectId}:progress";
    }

    /**
     * ล้างแคช % หลังบันทึกสำเร็จ — ข้อมูลบันทึกแล้ว ถ้าแคชล้ม (เช่น Redis ล่ม) ไม่ให้คำขอล้มตาม
     * report() ลง log แล้วทำต่อ ค่า % เก่าอาจค้างได้ไม่เกิน PROGRESS_TTL วินาที
     */
    private function forgetProgress(int $projectId): void
    {
        try {
            $this->cache->forget($this->progressKey($projectId));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** แจ้งผู้รับผิดชอบหลังบันทึกสำเร็จ — ล้มเมื่อไรก็แค่ report() ลง log แล้วจบปกติ */
    private function notifyStatusChanged(Task $task): void
    {
        if ($task->assignee_id === null) {
            return;
        }

        $message = sprintf('งาน "%s" เปลี่ยนเป็น %s', $task->title, $task->status);

        try {
            $result = $this->notifier->send($task->assignee, $message);
            if (($result['ok'] ?? false) !== true) {
                report(new RuntimeException("แจ้งเตือนไม่สำเร็จ (".($result['provider'] ?? 'ไม่ทราบ')."): {$message}"));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
