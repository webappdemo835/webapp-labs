<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\TaskMessages;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PATCH /api/v1/tasks/{id} — แก้บางฟิลด์: ไม่ส่งฟิลด์ใด = ไม่แก้ฟิลด์นั้น
 * ส่ง null ชัด ๆ กับ assignee_id / due_date = ล้างค่า, ส่ง null กับ title = 422
 * ฟิลด์นอกสัญญา (รวม project_id) = 422 ด้วย #[FailOnUnknownFields]
 * validationData(): ตรวจเฉพาะเนื้อหา JSON — ?status=doing ใน query string ไม่เปลี่ยนสถานะ
 * สิทธิ์ตรวจแล้วด้วย can:update,task บน route ก่อนถึงคลาสนี้
 */
#[FailOnUnknownFields]
class PatchTaskRequest extends FormRequest
{
    /** ตรวจเฉพาะเนื้อหา JSON ไม่รวม query string (ค่าเริ่มต้น $this->all() รวม query string ด้วย) */
    public function validationData(): array
    {
        return $this->json()->all();
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $task = $this->route('task');

        return [
            'title' => [
                'sometimes', 'required', 'string', 'max:100',
                // ส่งชื่อเดิมของงานนี้เองไม่นับว่าซ้ำ
                Rule::unique('tasks')->where('project_id', $task->project_id)->ignore($task->id),
            ],
            'status' => ['sometimes', Rule::in(['todo', 'doing', 'done'])],
            'assignee_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            // ปี 2000–2099 เหมือนฟอร์มเว็บ (ปี 0000 ผ่าน date_format แต่ PostgreSQL ปฏิเสธ = 500)
            'due_date' => ['bail', 'sometimes', 'nullable', 'date_format:Y-m-d',
                'after_or_equal:2000-01-01', 'before_or_equal:2099-12-31'],
        ];
    }

    public function messages(): array
    {
        return TaskMessages::MESSAGES + ['status.in' => 'สถานะต้องเป็น todo, doing หรือ done'];
    }

    public function attributes(): array
    {
        return TaskMessages::ATTRIBUTES + ['status' => 'สถานะ'];
    }
}
