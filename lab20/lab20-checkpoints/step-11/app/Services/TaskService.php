<?php

namespace App\Services;

use App\Events\TaskStatusChanged;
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
    private const SUMMARY_TTL = 60; // วินาที (Lab 20 ขั้น 11)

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
            $this->broadcastStatusChanged($task);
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
        $this->broadcastStatusChanged($task);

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

    /**
     * Lab 20 ขั้น 11: สรุปจำนวนงานต่อสถานะของโปรเจกต์ (แคช SUMMARY_TTL วินาที)
     * ใช้ได้เมื่อสมาชิกทุกคนของโปรเจกต์มีสิทธิ์เห็นตัวเลขรวมนี้เท่ากัน — ถ้าสิทธิ์ต่างกัน คีย์ต้องแยกตามผู้ใช้
     *
     * @return array{todo: int, doing: int, done: int}
     */
    public function statusSummary(Project $project): array
    {
        return $this->cache->remember(
            $this->summaryKey($project->id),
            self::SUMMARY_TTL,
            fn (): array => $this->computeStatusSummary($project),
        );
    }

    /** งานช้าจำลอง: LAB20_SLOW_MS (มิลลิวินาที) หน่วงก่อนนับ เพื่อให้เห็นความต่าง miss/hit — ค่าจริงของระบบไม่มีหน่วง */
    private function computeStatusSummary(Project $project): array
    {
        $slowMs = (int) config('lab20.slow_ms', 0);
        if ($slowMs > 0) {
            usleep($slowMs * 1000);
        }

        return $this->tasks->statusCounts($project->id);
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

    private function summaryKey(int $projectId): string
    {
        return "project:{$projectId}:status-summary";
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

            return; // แคชล่ม: report ครั้งเดียวพอ ไม่ต้องลองล้างคีย์สรุปซ้ำ (ค่าเก่าหมดอายุเองตาม TTL)
        }

        // สรุปต่อสถานะ: ล้างหลัง commit เท่านั้น (ถ้ามี transaction ครอบแล้ว rollback แคชเดิมยังตรงกับฐานข้อมูล;
        // ถ้าไม่มี transaction afterCommit รันทันที) — ครอบ create / เปลี่ยนสถานะ / ลบ ซึ่งเรียก forgetProgress ทุกจุด
        $this->afterCommit(function () use ($projectId): void {
            try {
                $this->cache->forget($this->summaryKey($projectId));
            } catch (Throwable $e) {
                report($e);
            }
        });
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

    /**
     * รัน $fn หลัง commit ของ transaction ที่ครอบอยู่ (ไม่มี transaction = รันทันที; rollback = ไม่รัน)
     * ไม่มี container ของ Laravel (เทสต์หน่วยล้วน) = รันทันที — เพื่อให้ TaskServiceTest เดิมยังรันได้โดยไม่เปลี่ยน
     */
    private function afterCommit(\Closure $fn): void
    {
        if (! app()->bound('db')) {
            $fn();

            return;
        }

        app('db')->afterCommit($fn);
    }

    /** เทสต์หน่วยล้วน (TaskServiceTest) มี Container เปล่า ไม่มีตัวส่งเหตุการณ์ — ข้ามการ broadcast แทนที่จะให้ report() ปนผลนับของเทสต์ */
    private function canBroadcast(): bool
    {
        return app()->bound('events');
    }

    /**
     * real-time เป็นผลข้างเคียง: ส่งหลัง commit เท่านั้น (afterCommit รันทันทีถ้าไม่มี transaction ครอบ)
     * Reverb ล่ม = report() ลง log แล้วจบปกติ ไม่ทำให้ PATCH ที่บันทึกสำเร็จแล้วกลายเป็น 500
     */
    private function broadcastStatusChanged(Task $task): void
    {
        if ($task->assignee_id === null || ! $this->canBroadcast()) {
            return;
        }
        $event = new TaskStatusChanged($task->id, $task->status, $task->assignee_id);
        $this->afterCommit(function () use ($event): void {
            try {
                event($event);
            } catch (Throwable $e) {
                report($e);
            }
        });
    }
}
