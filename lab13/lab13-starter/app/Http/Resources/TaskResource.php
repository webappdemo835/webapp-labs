<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * แปลง Task เป็น JSON ตามสัญญา (schema Task ใน public/docs/openapi.yaml)
 * เลือกฟิลด์เอง: ไม่ส่งคอลัมน์ภายใน (due_reminded_at) และชื่อฟิลด์ไม่ผูกกับตาราง
 */
class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'title' => $this->title,
            'status' => $this->status,
            'assignee_id' => $this->assignee_id,
            'due_date' => $this->due_date?->toDateString(),       // 2026-12-05 หรือ null
            'created_at' => $this->created_at?->toIso8601String(), // ISO 8601 พร้อมเขตเวลา
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /** ส่งภาษาไทยและ / ตามตัว (ค่าเริ่มต้นของ PHP เขียนเป็น \u0e2d... และ \/) — ยังเป็น JSON แบบ UTF-8 เหมือนเดิม */
    public function jsonOptions(): int
    {
        return JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    }
}
