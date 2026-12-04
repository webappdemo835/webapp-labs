<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * ตรวจฟอร์มออก API token (หน้า "API Token ของฉัน")
 * - ชื่อไม่ว่าง ≤ 50 ตัวอักษร  - ability เลือกได้เฉพาะ tasks:read / tasks:write  - อายุ 1 / 7 / 30 วัน (ค่าเริ่ม 7)
 * - ผู้ใช้ role guest ขอได้แค่ tasks:read (สิทธิ์ออก token แยกจากสิทธิ์ใช้งาน — Policy ยังตัดสินอีกชั้นตอนใช้ token)
 */
class StoreTokenRequest extends FormRequest
{
    public const ABILITIES = ['tasks:read', 'tasks:write'];

    public const EXPIRY_DAYS = [1, 7, 30];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['expires_in_days' => 7]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['string', 'distinct', 'in:'.implode(',', self::ABILITIES)],
            'expires_in_days' => ['required', 'integer', 'in:'.implode(',', self::EXPIRY_DAYS)],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->user()?->role === 'guest' && in_array('tasks:write', (array) $this->input('abilities'), true)) {
                    $validator->errors()->add('abilities', 'บัญชี guest ขอได้เฉพาะสิทธิ์ tasks:read');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'กรุณาตั้งชื่อ token',
            'name.max' => 'ชื่อ token ยาวได้ไม่เกิน 50 ตัวอักษร',
            'abilities.required' => 'เลือกสิทธิ์อย่างน้อย 1 อย่าง',
            'abilities.*.in' => 'สิทธิ์ที่เลือกได้มีแค่ tasks:read และ tasks:write',
            'expires_in_days.in' => 'อายุ token เลือกได้ 1, 7 หรือ 30 วัน',
        ];
    }
}
