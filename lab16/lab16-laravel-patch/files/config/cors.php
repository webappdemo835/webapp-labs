<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    // CORS เป็นกฎของเบราว์เซอร์ ไม่ใช่การยืนยันตัวตนหรือการควบคุมสิทธิ์ — curl และโปรแกรมอื่นไม่ถูกบังคับ
    // เปิดเฉพาะ API (หน้าเว็บของ taskboard เป็น same-origin อยู่แล้ว)
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PATCH', 'DELETE', 'OPTIONS'],

    // origin ที่แน่นอนจาก .env (คั่นด้วย ,) — นโยบายของวิชา: ไม่ใช้ *
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', 'http://127.0.0.1:8001'))))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Authorization', 'Content-Type', 'Accept', 'X-XSRF-TOKEN'],

    // header ที่ JavaScript ของ origin อื่นอ่านได้ (นอกจากชุดพื้นฐานที่เบราว์เซอร์เปิดให้อยู่แล้ว)
    'exposed_headers' => ['Location', 'Retry-After', 'X-RateLimit-Limit', 'X-RateLimit-Remaining'],

    'max_age' => 0,

    // API ใช้ Bearer token ไม่ใช้คุกกี้ → ไม่ส่ง credentials ข้ามต้นทาง
    'supports_credentials' => true,

];
