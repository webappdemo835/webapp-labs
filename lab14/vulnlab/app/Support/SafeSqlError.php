<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use PDOException;

/**
 * แปลง error ของฐานข้อมูลเป็นข้อความสอนที่ปลอดภัย: SQLSTATE + บรรทัดแรกของข้อความจาก PostgreSQL (ตัดให้สั้น)
 * ไม่ใช้ $e->getMessage() ของ Laravel เพราะมีคำสั่ง SQL เต็ม ชื่อฐาน host และพอร์ต
 * ซ่อนค่าการเชื่อมต่อ (ชื่อฐาน/role/host/รหัสผ่าน) อีเมล hash ของรหัสผ่าน และพาธไฟล์ ถ้าบังเอิญอยู่ในข้อความ
 */
final class SafeSqlError
{
    private const MAX_LENGTH = 160;

    public static function describe(QueryException $e): string
    {
        $pdo = $e->getPrevious();
        $info = $pdo instanceof PDOException && is_array($pdo->errorInfo) ? $pdo->errorInfo : [];
        $state = (string) ($info[0] ?? $e->getCode());
        $text = (string) ($info[2] ?? '');

        // บรรทัดแรกเท่านั้น (บรรทัดถัดไปของ PostgreSQL คือ LINE 1: <คำสั่ง SQL> และ HINT)
        $text = trim(strtok($text, "\n") ?: '');
        $text = preg_replace('/^(ERROR|FATAL|ข้อผิดพลาด):\s*/u', '', $text) ?? '';

        return 'SQLSTATE['.self::mask($state).'] '.mb_strimwidth(self::mask($text), 0, self::MAX_LENGTH, '…');
    }

    private static function mask(string $text): string
    {
        $connection = config('database.connections.'.config('database.default'), []);
        foreach (['password', 'username', 'database', 'host'] as $key) {
            $value = (string) ($connection[$key] ?? '');
            if (mb_strlen($value) >= 3) {
                $text = str_ireplace($value, '***', $text);
            }
        }

        $patterns = [
            '/[^\s@"\'()]+@[^\s@"\'()]+/u',              // อีเมล
            '/\$2[aby]\$\d{2}\$[.\/A-Za-z0-9]{20,}/',     // hash แบบ bcrypt
            '/\$argon2[a-z]*\$[^\s"\']+/',                // hash แบบ argon2
            '/[A-Za-z]:\\\\[^\s"\']+/',                   // พาธแบบ Windows
            '/\/(?:[\w.-]+\/)+[\w.-]*/u',                 // พาธแบบ /home/... /var/...
        ];

        return preg_replace($patterns, '***', $text) ?? '***';
    }
}
