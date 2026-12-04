<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ใส่ header ความปลอดภัยให้ทุกคำตอบที่ Laravel ส่ง (ลงทะเบียนเป็น global ด้วย $middleware->append ใน bootstrap/app.php)
 * - ไฟล์ static ใต้ public/ ที่เว็บเซิร์ฟเวอร์ส่งเองไม่ผ่าน middleware นี้ → หน้า Swagger UI จึงเปิดผ่านเส้นทาง /api-docs
 * - CSP ที่เส้นทางตั้งไว้เองแล้ว (เช่น /api-docs) ไม่ถูกทับ
 * - HSTS เฉพาะคำขอ HTTPS: ส่งผ่าน HTTP ไม่ได้ผล (เบราว์เซอร์ไม่สนใจ) และ RFC 6797 ห้ามส่ง
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;
        if (! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', config('security.csp'));
        }
        $headers->set('X-Frame-Options', 'DENY');            // เบราว์เซอร์เก่า; ตัวแทนสมัยใหม่คือ frame-ancestors ใน CSP
        $headers->set('X-Content-Type-Options', 'nosniff');   // ห้ามเดาชนิดไฟล์เอง
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', config('security.hsts'));
        }

        return $response;
    }
}
