<?php

/*
 * ตั้งค่า Spectator (hotmeteor/spectator 3.0.4) — ตรวจคำขอ/คำตอบในเทสต์ Laravel เทียบกับสัญญา OpenAPI
 * ใช้ในเทสต์:  Spectator::using('openapi.yaml');  แล้ว  ->assertValidRequest()->assertValidResponse(201)
 * ไฟล์สัญญาอยู่ที่ public/docs/openapi.yaml (ไฟล์เดียวกับ Swagger UI, Redocly และ Prism) → base_path = public/docs
 */
return [
    // แหล่งสัญญาที่ใช้เมื่อไม่ระบุ — local = ไฟล์ในเครื่อง (ไม่ดึงจากเครือข่าย)
    'default' => env('SPEC_SOURCE', 'local'),

    'sources' => [
        'local' => [
            'source' => 'local',
            'base_path' => env('SPEC_PATH', base_path('public/docs')),
        ],
    ],

    // path ในสัญญาเขียนเต็มแล้ว (/api/v1/bookings) จึงไม่ต้องมีคำนำหน้า
    'path_prefix' => '',

    // text = ข้อความอ่านง่ายพร้อมผัง schema ใน terminal
    'error_format' => env('SPECTATOR_ERROR_FORMAT', 'text'),

    // middleware ของ Spectator ถูกใส่หน้ากลุ่ม api (ทุกเส้นทางใน routes/api.php รวม webhook)
    'middleware_groups' => ['api'],
];
