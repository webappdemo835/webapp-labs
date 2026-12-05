<?php

namespace Tests\Feature\Api;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spectator\Spectator;
use Tests\TestCase;

/**
 * (hw13-kit) ตัวอย่างเทสต์ Spectator 1 ตัว — เขียนกับเฉลย tutor-api (resource bookings) ให้กลุ่มดูรูปแบบ แล้วเขียนของกลุ่มเอง
 * ต้องมี: composer require --dev hotmeteor/spectator:3.0.4 และ config/spectator.php ของ kit (อ่านสัญญาจาก public/docs/)
 * ← แก้: path, model/factory, ผู้ใช้ และ status ให้ตรงกับ resource หลักและสัญญาของกลุ่ม
 *
 * กติกา 2 แกน (docs/test-plan.md):
 *   assertValidResponse(status) ทุกกรณี
 *   assertValidRequest() เฉพาะคำขอที่ตรงสัญญา (รวมคำขอที่ได้ 403/404/409 ทางธุรกิจ) — ไม่เรียกกับคำขอที่ตั้งใจผิดสัญญา
 *   (ไม่ส่ง Basic, JSON พัง, Content-Type ผิด, ค่าผิด schema) เพราะจะตกด้วยเหตุ "คำขอผิดสัญญา" ซึ่งเป็นสิ่งที่ตั้งใจ
 * ข้อจำกัดที่ยืนยันแล้ว (405, header ของคำตอบ, security ของคำขอ): KNOWN_TOOL_LIMITS.md
 */
class ExampleContractTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Spectator::using('openapi.yaml');   // ชื่อไฟล์สัญญาใน public/docs/
    }

    /** คำขอตรงสัญญา + ผลทางธุรกิจ 200 → ตรวจทั้งคำขอและคำตอบ */
    public function test_get_one_matches_contract(): void
    {
        $user = User::factory()->create();          // ← factory ของกลุ่ม (รหัสผ่าน "password")
        $booking = Booking::factory()->create();    // ← resource หลักของกลุ่ม

        $this->withBasicAuth($user->email, 'password')
            ->getJson("/api/v1/bookings/{$booking->id}")
            ->assertValidRequest()
            ->assertValidResponse(200);
    }

    /** คำขอตั้งใจผิดสัญญา (ไม่ส่ง Basic ที่สัญญาบังคับ) → ตรวจเฉพาะคำตอบ 401 */
    public function test_401_matches_contract(): void
    {
        $booking = Booking::factory()->create();

        $this->getJson("/api/v1/bookings/{$booking->id}")
            ->assertValidResponse(401);
    }
}
