<?php

namespace App\Exceptions;

use DomainException;
use Throwable;

/**
 * ชื่องานซ้ำกับงานอื่นในโปรเจกต์เดียวกัน
 * เกิดได้ 2 ทาง: Service ตรวจพบก่อนบันทึก หรือฐานข้อมูลปฏิเสธด้วย 23505 (บันทึกชนกันพร้อมกัน)
 */
final class DuplicateTaskTitle extends DomainException
{
    public function __construct(
        public readonly string $title,
        ?Throwable $previous = null,
    ) {
        parent::__construct('มีงานชื่อนี้ในโปรเจกต์แล้ว', 0, $previous);
    }
}
