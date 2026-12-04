<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CSP เฉพาะหน้า /api-docs (Swagger UI): ผ่อน style-src 'unsafe-inline' และ img-src data: ให้หน้านี้หน้าเดียว
 * ไม่ผ่อน CSP ทั้งระบบ — หน้าอื่นใช้ค่าเริ่มต้นจาก SecurityHeaders (เหตุผลอยู่ใน config/security.php)
 */
class ApiDocsContentSecurityPolicy
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('Content-Security-Policy', config('security.csp_api_docs'));

        return $response;
    }
}
