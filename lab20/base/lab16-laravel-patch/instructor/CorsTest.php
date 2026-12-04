<?php

namespace Tests\Feature\Security;

use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * CORS ฝั่งเซิร์ฟเวอร์ (config/cors.php): อนุญาตเฉพาะ origin ใน CORS_ALLOWED_ORIGINS (เทสต์ = http://127.0.0.1:8001)
 * (แก้โดยแพตช์ lab16: เปิด supports_credentials + header X-XSRF-TOKEN ตาม Sanctum SPA — ค่าเดิม 'ไม่ส่ง credentials' ถูกเปลี่ยนโดยตั้งใจ)
 * CORS ไม่ใช่การควบคุมสิทธิ์: origin ที่ไม่อนุญาตไม่ได้ 403 — แค่ไม่มี Access-Control-Allow-Origin ให้เบราว์เซอร์
 */
#[Group('security')]
class CorsTest extends TestCase
{
    private function preflight(string $origin)
    {
        return $this->call('OPTIONS', '/api/v1/tasks', server: [
            'HTTP_ORIGIN' => $origin,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization,content-type',
        ]);
    }

    public function test_preflight_from_allowed_origin(): void
    {
        $this->preflight('http://127.0.0.1:8001')
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:8001')
            ->assertHeader('Access-Control-Allow-Methods', 'GET, POST, PATCH, DELETE, OPTIONS')
            ->assertHeader('Access-Control-Allow-Headers', 'authorization, content-type, accept, x-xsrf-token')
            ->assertHeader('Access-Control-Allow-Credentials', 'true');
    }

    /**
     * origin ที่ไม่อนุญาต: ไม่ได้ Access-Control-Allow-Origin "ของ origin นั้น" → เบราว์เซอร์บล็อก
     * ข้อสังเกตจากการรัน: เมื่ออนุญาตไว้ origin เดียว ไลบรารี CORS ของ Laravel (fruitcake/php-cors) ส่งค่า origin ที่อนุญาตนั้นเสมอ
     * (ไม่ใช่ไม่มี header) ส่วนเมื่ออนุญาตหลาย origin จะไม่ส่ง header ให้ origin ที่ไม่อยู่ในรายการ
     */
    public function test_preflight_from_other_origin_does_not_get_its_origin_allowed(): void
    {
        $response = $this->preflight('http://evil.example');

        $this->assertNotSame('http://evil.example', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('*', $response->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_with_two_allowed_origins_other_origin_gets_no_header(): void
    {
        config(['cors.allowed_origins' => ['http://127.0.0.1:8001', 'http://127.0.0.1:5173']]);

        $this->preflight('http://evil.example')->assertHeaderMissing('Access-Control-Allow-Origin');
        $this->preflight('http://127.0.0.1:5173')->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:5173');
    }

    public function test_401_for_allowed_origin_exposes_headers(): void
    {
        $this->get('/api/v1/tasks', ['Origin' => 'http://127.0.0.1:8001', 'Accept' => 'application/json'])
            ->assertUnauthorized()
            ->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:8001')
            ->assertHeader('Access-Control-Expose-Headers', 'Location, Retry-After, X-RateLimit-Limit, X-RateLimit-Remaining');
    }

    public function test_web_pages_are_not_cors_enabled(): void
    {
        $this->get('/login', ['Origin' => 'http://127.0.0.1:8001'])
            ->assertOk()
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }
}
