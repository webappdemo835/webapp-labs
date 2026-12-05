<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * header ความปลอดภัยของแอปจำลอง ควบคุมด้วยค่าเดียวใน .env:  VULNLAB_CSP=off | on
 *   off (ค่าตั้งต้นของ Lab) = ไม่ส่ง CSP → เห็น payload ของ XSS ทำงานก่อนแก้
 *   on  = ส่ง CSP ที่ไม่อนุญาตสคริปต์ inline → เบราว์เซอร์บล็อก onerror="..." (ชั้นป้องกันที่สอง ไม่ใช่การแก้ที่ต้นเหตุ)
 * เปลี่ยนค่าแล้วต้องรัน  php artisan config:clear  และเริ่มเซิร์ฟเวอร์ใหม่
 */
class ContentSecurityPolicy
{
    public const POLICY = "default-src 'self'; frame-ancestors 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (config('vulnlab.csp') === 'on') {
            $response->headers->set('Content-Security-Policy', self::POLICY);
        }

        return $response;
    }
}
