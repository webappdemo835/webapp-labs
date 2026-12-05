<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * แอปจำลองที่มีช่องโหว่ต้องใช้จากเครื่องตัวเองเท่านั้น: คำขอที่ไม่ได้มาจาก 127.0.0.1 หรือ ::1 ได้ 403
 * เป็นชั้นเสริมของ  php artisan serve --host=127.0.0.1  (ไม่ใช่การรับประกันเด็ดขาด — ห้ามเปิด 0.0.0.0/tunnel/port forwarding)
 * แอปนี้ไม่ตั้ง TrustProxies จึงใช้ที่อยู่ของผู้ต่อเข้ามาจริง (REMOTE_ADDR) ไม่เชื่อ header X-Forwarded-For
 */
class LocalOnly
{
    private const ALLOWED_IPS = ['127.0.0.1', '::1'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->ip(), self::ALLOWED_IPS, true)) {
            abort(403, 'แอปจำลองนี้เปิดให้ใช้จากเครื่องตัวเอง (127.0.0.1) เท่านั้น');
        }

        return $next($request);
    }
}
