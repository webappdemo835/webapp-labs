<?php

namespace App\Http\Problems;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * สร้างคำตอบข้อผิดพลาดแบบ Problem Details (RFC 9457) รูปเดียวทั้ง API
 * Content-Type: application/problem+json
 *   type     URI ของชนิดปัญหา (ไม่ระบุ = about:blank คือไม่มีความหมายเกินกว่า status code)
 *   title    สรุปชนิดปัญหา (about:blank ใช้ข้อความของ status เช่น Not Found)
 *   status   ต้องตรงกับ status ของ HTTP
 *   detail   คำอธิบายของครั้งนี้ (ใส่เมื่อมี)
 *   instance path ของคำขอที่เกิดปัญหา
 * สมาชิกเสริมใส่ใน $extra เช่น errors ของ 422 — ห้ามใส่ stack trace, SQL หรือชื่อคลาส
 */
final class Problem
{
    public static function response(
        int $status,
        ?string $title = null,
        ?string $detail = null,
        string $type = 'about:blank',
        array $extra = [],
        array $headers = [],
    ): JsonResponse {
        $body = [
            'type' => $type,
            'title' => $title ?? (Response::$statusTexts[$status] ?? 'Error'),
            'status' => $status,
        ];
        if ($detail !== null && $detail !== '') {
            $body['detail'] = $detail;
        }
        $body['instance'] = '/'.request()->path();

        return new JsonResponse(
            $body + $extra,
            $status,
            ['Content-Type' => 'application/problem+json'] + $headers,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }
}
