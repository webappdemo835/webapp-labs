<?php

namespace Tests\Feature\Security;

use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * HSTS สองกิ่งของ middleware SecurityHeaders: HTTP ไม่ส่ง / HTTPS ส่ง
 * นี่คือการทดสอบ middleware (จำลองคำขอ HTTPS ในเทสต์ — ไม่มีการเข้ารหัสจริง) ไม่ใช่การพิสูจน์ว่าเบราว์เซอร์บังคับ HSTS บน HTTPS จริง
 * (ต้องมีโดเมนและใบรับรองจริง ซึ่งไม่อยู่ในบทนี้)
 */
#[Group('security')]
class HstsTest extends TestCase
{
    public function test_plain_http_request_gets_no_hsts(): void
    {
        $this->get('http://127.0.0.1:8000/login')
            ->assertOk()
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_https_request_gets_hsts(): void
    {
        // URL แบบ https:// → Request::isSecure() เป็นจริง (ตัวแปร HTTPS=on ของคำขอ)
        $this->get('https://127.0.0.1:8000/login')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }
}
