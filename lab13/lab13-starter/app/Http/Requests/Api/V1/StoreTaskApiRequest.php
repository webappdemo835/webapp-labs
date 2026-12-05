<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\StoreTaskRequest;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;

/**
 * POST /api/v1/tasks — ใช้กฎเดิมของฟอร์มเว็บ (project_id, title, assignee_id, due_date)
 * #[FailOnUnknownFields]: คีย์ที่ไม่มีในกฎ = 422 แม้ค่าเป็น null (ตรงกับ additionalProperties: false ของ TaskCreate)
 * ส่ง status ตอนสร้างจึงได้ 422 — งานใหม่เป็น todo เสมอ
 * validationData(): ฟิลด์ที่ส่งทาง query string (เช่น ?title=...) ไม่ถูกนำมาตรวจและไม่ถูกบันทึก
 */
#[FailOnUnknownFields]
class StoreTaskApiRequest extends StoreTaskRequest
{
    /** ตรวจเฉพาะเนื้อหา JSON ไม่รวม query string (ค่าเริ่มต้น $this->all() รวม query string ด้วย) */
    public function validationData(): array
    {
        return $this->json()->all();
    }
}
