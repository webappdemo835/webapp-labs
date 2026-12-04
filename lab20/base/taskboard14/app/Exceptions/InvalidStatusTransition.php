<?php

namespace App\Exceptions;

use DomainException;

/**
 * เปลี่ยนสถานะผิดกฎ todo → doing → done
 * ข้อยกเว้นของระบบเอง ไม่รู้จัก HTTP — การตอบผู้ใช้อยู่ใน bootstrap/app.php
 */
final class InvalidStatusTransition extends DomainException
{
    public function __construct(
        public readonly string $from,
        public readonly string $to,
    ) {
        parent::__construct("ห้ามเปลี่ยน {$from} เป็น {$to}");
    }
}
