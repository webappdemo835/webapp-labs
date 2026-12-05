<?php

namespace Tests\Feature\Api;

use App\Models\SmsMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\SignsWebhook;
use Tests\TestCase;

/**
 * (hw13-kit) ตัวอย่างเทสต์ webhook 4 กรณีของ POST /api/v1/webhooks/notify (path เดียวกันทุกกลุ่ม) — เขียนกับเฉลย tutor-api
 * ใช้ tests/Support/SignsWebhook.php ลงลายมือชื่อ Standard Webhooks ด้วย PARTNER_WEBHOOK_SECRET ค่าทดสอบใน phpunit.xml
 * ← แก้: payload (webhookPayload), ตารางใบรับ (webhook_receipts), ข้อมูลที่ webhook เปลี่ยน (ที่นี่ = sms_messages.status) ให้ตรงกับของกลุ่ม
 * ไม่ใช้ partner-sim และไม่ต่อเครือข่าย; ไม่มีกรณี 401 (webhook ไม่ใช้ Basic)
 */
class ExampleWebhookTest extends TestCase
{
    use RefreshDatabase;
    use SignsWebhook;

    protected function tearDown(): void
    {
        Carbon::setTestNow();   // คืนเวลาจริงเสมอ แม้เทสต์ตก
        parent::tearDown();
    }

    /** ข้อมูลที่ webhook จะไปเปลี่ยน (ของกลุ่มอาจเป็นตารางอื่น) — สร้างในเทสต์ ไม่ต้องมี factory */
    private function acceptedSms(string $partnerId): SmsMessage
    {
        $user = User::factory()->withPhone()->create();

        return SmsMessage::create(['user_id' => $user->id, 'to_phone' => $user->phone, 'message' => 'x',
            'idempotency_key' => (string) Str::uuid(), 'partner_message_id' => $partnerId, 'status' => 'accepted']);
    }

    /** 1) ขาด header → 400 และไม่มีใบรับ */
    public function test_missing_header_returns_400(): void
    {
        $this->postSignedWebhook($this->webhookPayload('msg_a1'), 'evt_kit_a1', ['webhook-signature' => null])
            ->assertBadRequest()
            ->assertHeader('Content-Type', 'application/problem+json');

        $this->assertSame(0, DB::table('webhook_receipts')->where('webhook_id', 'evt_kit_a1')->count());
    }

    /** 2) ลายมือชื่อผิด → 403 และข้อมูลไม่เปลี่ยน */
    public function test_bad_signature_returns_403(): void
    {
        $sms = $this->acceptedSms('msg_b2');

        $this->postSignedWebhook($this->webhookPayload('msg_b2'), 'evt_kit_b2', ['webhook-signature' => 'v1,'.base64_encode('not-the-signature')])
            ->assertForbidden();

        $this->assertSame('accepted', $sms->fresh()->status);
    }

    /** 3) timestamp เก่า 10 นาที (ลงชื่อถูก) → 403 — ตัวช่วยอ่านเวลาจาก now() จึงย้อนเวลาของผู้ส่งด้วย Carbon::setTestNow() */
    public function test_old_timestamp_returns_403(): void
    {
        $sms = $this->acceptedSms('msg_c3');

        Carbon::setTestNow(now()->subMinutes(10));
        $response = $this->postSignedWebhook($this->webhookPayload('msg_c3'), 'evt_kit_c3');
        Carbon::setTestNow();

        $response->assertForbidden();
        $this->assertSame('accepted', $sms->fresh()->status);
    }

    /** 4) ปกติ → 204 + ข้อมูลเปลี่ยน; ส่งซ้ำ webhook-id เดิม → 204 และไม่เกิดแถวใหม่ */
    public function test_valid_then_repeated_webhook_returns_204_without_new_row(): void
    {
        $sms = $this->acceptedSms('msg_d4');

        $this->postSignedWebhook($this->webhookPayload('msg_d4'), 'evt_kit_d4')->assertNoContent();
        $this->assertSame('delivered', $sms->fresh()->status);
        $rows = DB::table('webhook_receipts')->count();

        $this->postSignedWebhook($this->webhookPayload('msg_d4'), 'evt_kit_d4')->assertNoContent();
        $this->assertSame($rows, DB::table('webhook_receipts')->count());
        $this->assertSame(1, DB::table('webhook_receipts')->where('webhook_id', 'evt_kit_d4')->count());
    }
}
