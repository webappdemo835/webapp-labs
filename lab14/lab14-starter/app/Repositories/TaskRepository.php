<?php

namespace App\Repositories;

use App\Models\Task;

/**
 * ที่เก็บงาน — Service รู้จักแค่ interface นี้ (ห้ามแก้ลายเซ็น)
 * ตัวจริงคือ EloquentTaskRepository ตัวทดสอบคือ tests/Support/InMemoryTaskRepository
 */
interface TaskRepository
{
    /** สร้างงานใหม่ status = 'todo' เสมอ (ค่าเริ่มต้นของโมเดล) */
    public function create(array $attributes): Task;

    /** บันทึกการแก้ไขของงานที่มีอยู่ */
    public function save(Task $task): Task;

    /** ลบแถว (task_tags/attachments ลบตาม CASCADE) แล้วลบไฟล์ต้นฉบับ + ภาพย่อหลัง commit */
    public function delete(Task $task): void;

    /** มีงานชื่อนี้ในโปรเจกต์แล้วหรือยัง (ไม่นับงาน $ignoreTaskId) */
    public function titleExists(int $projectId, string $title, ?int $ignoreTaskId = null): bool;

    /** จำนวนงานแยกตามสถานะ ['todo' => n, 'doing' => n, 'done' => n] */
    public function statusCounts(int $projectId): array;
}
