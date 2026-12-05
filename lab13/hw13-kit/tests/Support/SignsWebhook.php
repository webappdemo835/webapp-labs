<?php

namespace Tests\Support;

use Illuminate\Testing\TestResponse;

/**
 * ตัวช่วยส่ง webhook ที่ลงลายมือชื่อแบบ Standard Webhooks ในเทสต์ (ใช้ใน class ที่ extends Tests\TestCase)
 *   webhook-signature = "v1," + base64( HMAC-SHA256( key, "{webhook-id}.{webhook-timestamp}.{เนื้อหาดิบ}" ) )
 *   key = ส่วนหลัง "whsec_" ที่ถอด base64 แล้ว (ไม่ใช่สตริง whsec_... ทั้งก้อน)
 * secret มาจาก config('services.partner.webhook_secret') = PARTNER_WEBHOOK_SECRET ค่าทดสอบใน phpunit.xml (ไม่ใช่ secret จริง)
 *
 * เวลา (webhook-timestamp) ของตัวช่วยอ่านจาก now() ของ Laravel → ใช้ Carbon::setTestNow() ย้อนเวลาเฉพาะฝั่ง "ผู้ส่ง" ได้
 *   ฝั่งแอป (StandardWebhookVerifier::isFresh) ใช้ time() ของ PHP ซึ่ง setTestNow ไม่เปลี่ยน
 *   → ตั้ง setTestNow(now()->subMinutes(10)) แล้วส่ง = จำลอง webhook ที่ timestamp เก่าเกิน 5 นาที (403)
 *   อย่าลืม Carbon::setTestNow() (ไม่มีอาร์กิวเมนต์) เพื่อคืนเวลาจริงหลังใช้
 *
 * ส่งเนื้อหาดิบด้วย $this->call(...) ไม่ใช้ postJson(): ลายมือชื่อคำนวณจากไบต์ที่ส่งจริง ถ้าให้ Laravel แปลง array เป็น JSON เอง
 * ไบต์อาจไม่ตรงกับที่ลงชื่อ
 */
trait SignsWebhook
{
    protected string $webhookUri = '/api/v1/webhooks/notify';

    /** เนื้อหาตัวอย่างตาม schema WebhookEvent ของสัญญา */
    protected function webhookPayload(string $messageId, string $type = 'message.delivered'): array
    {
        return [
            'type' => $type,
            'timestamp' => now()->utc()->format('Y-m-d\TH:i:s\Z'),
            'data' => ['message_id' => $messageId],
        ];
    }

    /** ลายมือชื่อของข้อความดิบ (ค่าใน header webhook-signature) */
    protected function webhookSignature(string $id, string $timestamp, string $raw, ?string $secret = null): string
    {
        $secret ??= (string) config('services.partner.webhook_secret');
        $key = base64_decode(substr($secret, strlen('whsec_')), true);

        return 'v1,'.base64_encode(hash_hmac('sha256', "{$id}.{$timestamp}.{$raw}", (string) $key, true));
    }

    /**
     * ส่ง webhook ที่ลงชื่อถูกต้อง (หรือแก้บางส่วนผ่าน $overrideHeaders เพื่อทำกรณีผิด)
     *
     * @param  array<string, string|null>  $overrideHeaders  เช่น ['webhook-signature' => 'v1,ผิด'] หรือ ['webhook-id' => null] = ไม่ส่ง header นั้น
     */
    protected function postSignedWebhook(array $payload, ?string $id = null, array $overrideHeaders = []): TestResponse
    {
        $raw = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $id ??= 'evt_'.bin2hex(random_bytes(8));
        $timestamp = (string) now()->getTimestamp();

        $headers = array_merge([
            'webhook-id' => $id,
            'webhook-timestamp' => $timestamp,
            'webhook-signature' => $this->webhookSignature($id, $timestamp, $raw),
        ], $overrideHeaders);

        return $this->postRawWebhook($raw, $headers);
    }

    /** ส่งเนื้อหาดิบพร้อม header ที่กำหนดเอง (header ที่ค่าเป็น null = ไม่ส่ง) */
    protected function postRawWebhook(string $raw, array $headers): TestResponse
    {
        $headers = array_filter(['Content-Type' => 'application/json', 'Accept' => 'application/json'] + $headers, fn ($v) => $v !== null);

        return $this->call('POST', $this->webhookUri, [], [], [], $this->transformHeadersToServerVars($headers), $raw);
    }
}
