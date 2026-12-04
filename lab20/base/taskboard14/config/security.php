<?php

/**
 * ค่าความปลอดภัยของ taskboard (อ่านจาก .env ที่นี่ที่เดียว — โค้ดอื่นใช้ config('security.*') จึงยังทำงานหลัง config:cache)
 * ตัวเลขของ limiter เป็นค่าสาธิตสำหรับสอน ไม่ใช่ค่าแนะนำของระบบจริง (ระบบจริงปรับตามข้อมูลการใช้งาน)
 */
return [

    // ===== Rate limiting (ครั้งต่อช่วงเวลา) — นับใน cache store ของ .env (CACHE_STORE=database) =====
    'rate_limits' => [
        // ip: ตาข่ายหยาบก่อนยืนยันตัวตน นับเฉพาะคำขอ api/* ต่อ IP — สูงกว่าผู้ใช้ปกติมาก เพราะหลายคนหลัง NAT อาจใช้ IP เดียวกัน
        'ip_per_minute' => (int) env('RATE_LIMIT_IP', 120),
        // api: ต่อผู้ใช้หลังยืนยันตัวตน (หรือ IP ถ้ายังไม่รู้ตัวผู้ใช้)
        'api_per_minute' => (int) env('RATE_LIMIT_API', 60),
        // login: ฟอร์มล็อกอินเว็บ ต่ออีเมล+IP และต่อ IP อย่างเดียว (ชะลอการเดารหัสผ่าน/credential stuffing)
        'login_per_minute' => (int) env('RATE_LIMIT_LOGIN', 5),
        'login_ip_per_minute' => (int) env('RATE_LIMIT_LOGIN_IP', 20),
        // tokens: การออก API token ต่อผู้ใช้ต่อชั่วโมง
        'tokens_per_hour' => (int) env('RATE_LIMIT_TOKENS', 10),
    ],

    // ===== Security headers (middleware SecurityHeaders) =====
    // จุดเริ่มต้นสำหรับหน้า HTML ธรรมดา ไม่ใช่ policy ที่เหมาะกับทุกหน้า — หน้า /api-docs ใช้ policy ของตัวเอง
    'csp' => "default-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'",
    // Swagger UI ใส่ style แบบ inline และโหลดภาพแบบ data: → ผ่อนเฉพาะ style-src และ img-src ของหน้านี้หน้าเดียว
    'csp_api_docs' => "default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none'; base-uri 'self'; frame-ancestors 'none'",
    // HSTS ส่งเฉพาะคำขอ HTTPS (RFC 6797 §7.2) — บนเครื่องพัฒนา http://127.0.0.1 จึงไม่เห็น header นี้
    'hsts' => 'max-age=31536000; includeSubDomains',
];
