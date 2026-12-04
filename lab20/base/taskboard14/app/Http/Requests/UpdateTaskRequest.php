<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ตรวจฟอร์มแก้งาน — ไม่มีกฎ status (เปลี่ยนสถานะได้ทาง PATCH /tasks/{task}/status เท่านั้น)
 * และแก้ project_id ไม่ได้
 */
class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ตรวจแล้วด้วย can:update,task
    }

    public function rules(): array
    {
        $task = $this->route('task');

        return [
            'title' => [
                'required', 'string', 'max:100',
                // ชื่อเดิมของงานนี้เองไม่นับว่าซ้ำ (id มาจากโมเดลที่ผูกกับ route ไม่ใช่จากฟอร์ม)
                Rule::unique('tasks')->where('project_id', $task->project_id)->ignore($task),
            ],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            // bail: ค่าผิดรูปแบบ (เช่น มี NUL) หยุดที่ date_format ไม่ไปถึงกฎเปรียบเทียบวันที่ (ไม่งั้น 500)
            'due_date' => ['bail', 'nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2099-12-31'],
        ];
    }

    public function messages(): array
    {
        return TaskMessages::MESSAGES;
    }

    public function attributes(): array
    {
        return TaskMessages::ATTRIBUTES;
    }
}
