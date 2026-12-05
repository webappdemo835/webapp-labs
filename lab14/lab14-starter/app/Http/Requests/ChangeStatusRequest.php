<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ตรวจว่าค่าสถานะเป็น 1 ใน 3 ค่า — ส่วนลำดับ todo → doing → done ตรวจใน Task::moveTo()
 */
class ChangeStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ตรวจแล้วด้วย can:changeStatus,task
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['todo', 'doing', 'done'])],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'กรุณาเลือกสถานะ',
            'status.in' => 'สถานะต้องเป็น todo, doing หรือ done',
        ];
    }
}
