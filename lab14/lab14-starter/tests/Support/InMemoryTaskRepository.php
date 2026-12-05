<?php

namespace Tests\Support;

use App\Exceptions\DuplicateTaskTitle;
use App\Models\Task;
use App\Repositories\TaskRepository;

/**
 * TaskRepository ในหน่วยความจำสำหรับเทสต์ (ไม่ต่อฐานข้อมูล)
 * เก็บสำเนาของงาน (clone) เหมือนแถวในฐานข้อมูล — object ที่ Service แก้แล้วไม่ save จึงไม่ถูกเก็บ
 * ชื่อซ้ำในโปรเจกต์เดียวกันโยน DuplicateTaskTitle เหมือน UNIQUE(project_id, title)
 */
final class InMemoryTaskRepository implements TaskRepository
{
    /** @var array<int, Task> */
    private array $rows = [];

    private int $nextId = 1;

    public function create(array $attributes): Task
    {
        $task = new Task($attributes);
        $this->assertUnique($task);
        $task->id = $this->nextId++;
        $task->exists = true;
        $this->rows[$task->id] = clone $task;

        return $task;
    }

    public function save(Task $task): Task
    {
        $this->assertUnique($task);
        $this->rows[$task->id] = clone $task;

        return $task;
    }

    public function delete(Task $task): void
    {
        unset($this->rows[$task->id]);
    }

    public function titleExists(int $projectId, string $title, ?int $ignoreTaskId = null): bool
    {
        foreach ($this->rows as $row) {
            if ($row->project_id === $projectId && $row->title === $title && $row->id !== $ignoreTaskId) {
                return true;
            }
        }

        return false;
    }

    public function statusCounts(int $projectId): array
    {
        $counts = ['todo' => 0, 'doing' => 0, 'done' => 0];
        foreach ($this->rows as $row) {
            if ($row->project_id === $projectId) {
                $counts[$row->status]++;
            }
        }

        return $counts;
    }

    /** อ่านแถวที่ "บันทึกแล้ว" กลับมาตรวจในเทสต์ (null = ไม่มี/ถูกลบ) */
    public function find(int $id): ?Task
    {
        return isset($this->rows[$id]) ? clone $this->rows[$id] : null;
    }

    private function assertUnique(Task $task): void
    {
        if ($this->titleExists($task->project_id, $task->title, $task->id)) {
            throw new DuplicateTaskTitle($task->title);
        }
    }
}
