<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * ตรวจไฟล์แนบ: pdf, png, jpg, webp ไม่เกิน 5 MiB (max:5120 หน่วย KiB)
 * ไฟล์ที่ตรวจเนื้อแล้วว่าเป็นรูปต้องไม่เกิน 4000 × 4000 px (PDF ไม่ตรวจมิติ)
 */
class StoreAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ตรวจแล้วด้วย can:create,App\Models\Attachment,task
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required', 'file', 'mimes:pdf,png,jpg,webp', 'max:5120',
                Rule::when($this->uploadIsImage(), ['image', 'dimensions:max_width=4000,max_height=4000']),
            ],
        ];
    }

    /**
     * ชื่อไฟล์ที่เครื่องผู้ใช้ส่งมาถูกเก็บในคอลัมน์ original_name (varchar 255)
     * ยาวเกินหรือไม่ใช่ UTF-8 ที่ถูกต้อง PostgreSQL ปฏิเสธ (500) จึงตรวจก่อนเก็บไฟล์
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $file = $this->file('file');
            if (! $file instanceof UploadedFile || $validator->errors()->has('file')) {
                return;
            }
            $name = $file->getClientOriginalName();
            if (! mb_check_encoding($name, 'UTF-8') || str_contains($name, "\0")) {
                $validator->errors()->add('file', 'ชื่อไฟล์มีอักขระที่ใช้ไม่ได้ กรุณาเปลี่ยนชื่อไฟล์');
            } elseif (mb_strlen($name) > 255) {
                $validator->errors()->add('file', 'ชื่อไฟล์ยาวเกิน 255 ตัวอักษร กรุณาเปลี่ยนชื่อไฟล์');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'กรุณาเลือกไฟล์',
            'file.file' => 'แนบได้ครั้งละ 1 ไฟล์',
            // PHP รับไฟล์ไม่สำเร็จก่อนถึงกฎของ Laravel — สาเหตุที่พบบ่อยคือเกิน upload_max_filesize ใน php.ini
            // แต่อัปโหลดไม่ครบหรือเขียนไฟล์ชั่วคราวไม่ได้ก็ได้ข้อความนี้ จึงไม่ฟันธงว่าไฟล์ใหญ่เกิน
            'file.uploaded' => 'อัปโหลดไม่สำเร็จ ไฟล์อาจใหญ่เกินที่เครื่องรับได้',
            'file.mimes' => 'รับเฉพาะไฟล์ pdf, png, jpg หรือ webp',
            'file.max' => 'ไฟล์ต้องไม่เกิน 5 MiB',
            'file.image' => 'ไฟล์รูปไม่ถูกต้อง',
            'file.dimensions' => 'รูปต้องกว้างและสูงไม่เกิน 4000 พิกเซล',
        ];
    }

    /**
     * ชนิดที่ fileinfo อ่านจากเนื้อไฟล์ (ไม่ใช่นามสกุล) เป็นรูปหรือไม่
     * คำขอที่ส่ง file[] มาได้ array ไม่ใช่ UploadedFile → ตอบ false ให้กฎ file ปฏิเสธตามปกติ (ไม่ใช่ 500)
     */
    private function uploadIsImage(): bool
    {
        $file = $this->file('file');

        return $file instanceof UploadedFile && $file->isValid()
            && str_starts_with((string) $file->getMimeType(), 'image/');
    }
}
