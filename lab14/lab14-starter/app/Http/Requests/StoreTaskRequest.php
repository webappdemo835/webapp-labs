<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ตรวจข้อมูลฟอร์มสร้างงานก่อนเข้า Controller
 * สิทธิ์ตรวจแล้วด้วย can:create,App\Models\Task บน route จึงคืน true
 */
class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'title' => [
                'required', 'string', 'max:100',
                Rule::unique('tasks')->where('project_id', $this->integer('project_id')),
            ],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            // ปีต้องอยู่ในช่วงที่ระบบรองรับ: date_format อย่างเดียวรับปี 0000 ได้ แต่ PostgreSQL ไม่รับ (500)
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
