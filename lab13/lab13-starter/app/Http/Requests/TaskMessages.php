<?php

namespace App\Http\Requests;

/**
 * ข้อความภาษาไทยของฟอร์มงาน (ใช้ร่วมกันระหว่างฟอร์มสร้างและฟอร์มแก้)
 */
final class TaskMessages
{
    public const MESSAGES = [
        'project_id.required' => 'กรุณาเลือกโปรเจกต์',
        'project_id.integer' => 'โปรเจกต์ที่เลือกไม่ถูกต้อง',
        'project_id.exists' => 'ไม่พบโปรเจกต์ที่เลือก',
        'title.required' => 'ชื่องานต้องไม่ว่าง',
        'title.string' => 'ชื่องานต้องเป็นข้อความ',
        'title.max' => 'ชื่องานยาวเกิน 100 ตัวอักษร',
        'title.unique' => 'มีงานชื่อนี้ในโปรเจกต์แล้ว',
        'assignee_id.integer' => 'ผู้รับผิดชอบที่เลือกไม่ถูกต้อง',
        'assignee_id.exists' => 'ไม่พบผู้รับผิดชอบที่เลือก',
        'due_date.date_format' => 'กำหนดส่งต้องเป็นวันที่ในรูปแบบ ปปปป-ดด-วว',
        'due_date.after_or_equal' => 'กำหนดส่งต้องเป็นปี 2000–2099',
        'due_date.before_or_equal' => 'กำหนดส่งต้องเป็นปี 2000–2099',
    ];

    public const ATTRIBUTES = [
        'project_id' => 'โปรเจกต์',
        'title' => 'ชื่องาน',
        'assignee_id' => 'ผู้รับผิดชอบ',
        'due_date' => 'กำหนดส่ง',
    ];
}
