<?php

namespace App\Exceptions;

use DomainException;

/**
 * ชื่องานผิดกฎ (ว่างหลังตัดช่องว่าง หรือยาวเกิน 100 ตัวอักษร)
 * ด่านสุดท้ายใน Service สำหรับผู้เรียกทุกแบบ — หน้าเว็บมี Form Request กันไว้ก่อนแล้ว
 */
final class InvalidTaskTitle extends DomainException
{
}
