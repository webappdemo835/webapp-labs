<?php

namespace Tests\Feature;

use App\Http\Middleware\ContentSecurityPolicy;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * ชั้นกันของแอปจำลอง (ไม่ใช่ช่องโหว่ที่ต้องแก้ — ต้องผ่านตั้งแต่ก่อนแก้): LocalOnly, แถบเตือน, CSP off/on
 * ไม่ใช้ฐานข้อมูล (หน้า /login และหน้า 403 ไม่อ่านตารางใด)
 */
#[Group('safety')]
class LabSafetyTest extends TestCase
{
    public function test_warning_banner_is_on_every_page(): void
    {
        $this->get('/login')->assertOk()->assertSee('แอปจำลองที่มีช่องโหว่ — ใช้ฝึกบนเครื่องตัวเองเท่านั้น');
        $this->get('/no-such-page')->assertNotFound()->assertSee('แอปจำลองที่มีช่องโหว่ — ใช้ฝึกบนเครื่องตัวเองเท่านั้น');
    }

    public function test_loopback_addresses_are_allowed(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->get('/login')->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '::1'])->get('/login')->assertOk();
    }

    public function test_other_addresses_get_403(): void
    {
        foreach (['192.168.1.50', '10.0.0.7', '172.16.5.9'] as $ip) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])->get('/login')->assertForbidden();
        }
        // ปลอม header X-Forwarded-For เป็น 127.0.0.1 ไม่ช่วย (แอปไม่เชื่อ proxy)
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.50'])
            ->withHeader('X-Forwarded-For', '127.0.0.1')
            ->get('/login')->assertForbidden();
    }

    public function test_csp_off_sends_no_header(): void
    {
        config(['vulnlab.csp' => 'off']);
        $this->get('/login')->assertOk()->assertHeaderMissing('Content-Security-Policy');
    }

    public function test_csp_on_sends_policy(): void
    {
        config(['vulnlab.csp' => 'on']);
        $this->get('/login')->assertOk()
            ->assertHeader('Content-Security-Policy', "default-src 'self'; frame-ancestors 'none'");
        $this->assertSame("default-src 'self'; frame-ancestors 'none'", ContentSecurityPolicy::POLICY);
    }
}
