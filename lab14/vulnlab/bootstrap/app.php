<?php

use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\LocalOnly;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // ชั้นกันเครือข่าย: ทุกคำขอ (รวมหน้า login และหน้า 404) ต้องมาจากเครื่องนี้เท่านั้น — ใส่ไว้ลำดับแรกสุด
        $middleware->prepend(LocalOnly::class);
        // header CSP ของแอปจำลอง (เปิด/ปิดด้วย VULNLAB_CSP ใน .env)
        $middleware->append(ContentSecurityPolicy::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // ไม่มีตัวจัดการพิเศษ: APP_DEBUG=false → Laravel แสดงหน้า resources/views/errors/*.blade.php (ไม่มี stack trace)
    })->create();
