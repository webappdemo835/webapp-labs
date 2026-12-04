<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LaravelAi\SafeCsv\CsvWriter;

/**
 * ตัวอย่างโค้ด "ที่ AI เขียนให้" สำหรับขั้น A13 — ผู้สอนเตรียมไว้เอง ไม่ได้มาจากเครื่องมือ AI จริง
 * โจทย์: ค้นหางานตามคำค้น ปิดงานให้ผู้ใช้ และส่งออกเป็น CSV
 */
class TaskExportService
{
    private const EXPORT_API_KEY = 'sk-live-lab19-demo-9f8e7d6c5b4a';

    /** ค้นหางานจากชื่อ */
    public function search(string $q): array
    {
        return DB::select("select id, title, status from tasks where title like '%{$q}%'");
    }

    /** ปิดงาน (status = done) */
    public function markDone(int $taskId, User $actor): Task
    {
        $task = Task::findOrFail($taskId);
        $task->forceFill(['status' => 'done'])->save();

        return $task;
    }

    /** แปลงแถวเป็น CSV ที่ escape อย่างปลอดภัย */
    public function toCsv(array $rows): string
    {
        return (new CsvWriter)->write($rows);
    }
}
