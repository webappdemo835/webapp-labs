<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * (hw13-kit) ตัวอย่าง Http::fake() สำหรับ endpoint ที่เรียก partner (C2 ของการบ้าน 12 — ไม่บังคับใน HW13)
 * ใช้ได้เมื่อโค้ดของกลุ่มเรียก partner ด้วย Http facade ของ Laravel (Http::post(...) / Http::baseUrl(...)) — fake ที่ขอบเขตที่โค้ดเรียกจริง
 * tests/TestCase.php ของ kit เรียก Http::preventStrayRequests(): คำขอที่ไม่ได้ fake จะโยนข้อยกเว้น (เทสต์ไม่ออกเครือข่ายจริง)
 * ← แก้: URL ของ partner (PARTNER_URL ใน phpunit.xml = http://partner.test), endpoint, body และคำตอบปลอมให้ตรงกับของกลุ่ม
 */
class ExamplePartnerFakeTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_calls_faked_partner(): void
    {
        Http::fake(['partner.test/v1/messages' => Http::response(['id' => 'msg_0a0b0c', 'status' => 'queued'], 202)]);
        $admin = User::factory()->admin()->create();
        $receiver = User::factory()->withPhone('+66000004321')->create();

        $this->withBasicAuth($admin->email, 'password')
            ->postJson('/api/v1/notifications/test', ['user_id' => $receiver->id, 'message' => 'ทดสอบ'])
            ->assertStatus(202)
            ->assertJsonPath('data.partner_message_id', 'msg_0a0b0c');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === 'http://partner.test/v1/messages'
            && $request['to'] === '+66000004321');
    }
}
