<?php

namespace App\Repositories;

use App\Exceptions\DuplicateTaskTitle;
use App\Models\Task;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * TaskRepository ที่ใช้ Eloquent กับ PostgreSQL
 * แต่ละเมธอดเป็นคำสั่งเดียวที่ commit เอง (ไม่มีใครครอบด้วย DB::transaction)
 */
final class EloquentTaskRepository implements TaskRepository
{
    /** ชื่อ constraint UNIQUE(project_id, title) ที่ migration สร้าง */
    private const TITLE_UNIQUE = 'tasks_project_id_title_unique';

    public function create(array $attributes): Task
    {
        try {
            return Task::create($attributes);
        } catch (UniqueConstraintViolationException $e) {
            throw $this->translate($e, (string) ($attributes['title'] ?? ''));
        }
    }

    public function save(Task $task): Task
    {
        try {
            $task->save();
        } catch (UniqueConstraintViolationException $e) {
            throw $this->translate($e, (string) $task->title);
        }

        return $task;
    }

    public function delete(Task $task): void
    {
        // อ่านรายการไฟล์ก่อน เพราะหลังลบงาน แถว attachments จะหายไปตาม CASCADE
        $files = $task->attachments()->get(['disk', 'path', 'thumbnail_path']);

        $task->delete();

        DB::afterCommit(function () use ($files) {
            foreach ($files->groupBy('disk') as $disk => $rows) {
                $paths = $rows->flatMap->storedPaths()->all();
                try {
                    if (! Storage::disk($disk)->delete($paths)) {
                        report(new RuntimeException("ลบไฟล์ไม่สำเร็จ (ไฟล์กำพร้า) ดิสก์ {$disk}: ".implode(', ', $paths)));
                    }
                } catch (Throwable $e) {
                    report($e); // ลบไฟล์ไม่ได้ไม่ย้อนการลบงาน
                }
            }
        });
    }

    public function titleExists(int $projectId, string $title, ?int $ignoreTaskId = null): bool
    {
        return Task::query()
            ->where('project_id', $projectId)
            ->where('title', $title)
            ->when($ignoreTaskId !== null, fn ($q) => $q->whereKeyNot($ignoreTaskId))
            ->exists();
    }

    public function statusCounts(int $projectId): array
    {
        $counts = Task::query()
            ->where('project_id', $projectId)
            ->selectRaw('status, count(*) AS n')
            ->groupBy('status')
            ->pluck('n', 'status');

        return [
            'todo' => (int) ($counts['todo'] ?? 0),
            'doing' => (int) ($counts['doing'] ?? 0),
            'done' => (int) ($counts['done'] ?? 0),
        ];
    }

    /** แปลงเฉพาะ 23505 ของชื่องานซ้ำ — UNIQUE อื่นโยนต่อตามเดิม */
    private function translate(UniqueConstraintViolationException $e, string $title): Throwable
    {
        return str_contains($e->getMessage(), self::TITLE_UNIQUE)
            ? new DuplicateTaskTitle($title, $e)
            : $e;
    }
}
