<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * V1–V5 — POST /api/v1/tasks ที่ข้อมูลไม่ผ่านการตรวจ → 422 และจำนวนงานในฐานไม่เปลี่ยน (ขั้น 10)
 * provider เป็น public static และคืนแค่ค่าธรรมดา (ชื่อไฟล์ใน requests/, ฟิลด์ที่คาดว่าผิด, ตัวเลือก true/false)
 * PHPUnit เรียก provider ก่อนแอป Laravel พร้อม → ห้ามเรียก factory, base_path(), config() ใน provider
 * อ่านไฟล์ JSON และสร้างโมเดลภายใน test method เท่านั้น
 */
class TaskValidationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * ชุดตัวแทน 1 ชุด เพื่อให้ PHPUnit ค้นเจอเทสต์ (provider ที่คืนอาร์เรย์ว่าง = PHPUnit รายงานว่า provider ไม่ถูกต้อง)
     * ขั้น 10: แทนด้วย 5 ชุด V1–V5 — ชื่อว่าง, ยาว 101 ตัว, โปรเจกต์ไม่มีจริง, ชื่อซ้ำในโปรเจกต์, มีฟิลด์ status
     * รูปแบบแต่ละชุด: 'ชื่อชุด' => [ชื่อไฟล์ใน requests/ (ไม่มี .json), [ฟิลด์ที่คาดใน errors], ใช้ project_id จาก factory หรือไม่]
     */
    public static function invalidTaskBodies(): array
    {
        return [
            'ชุดตัวแทน (แทนด้วย V1–V5)' => ['bad-empty-title', ['title'], true],
        ];
    }

    #[DataProvider('invalidTaskBodies')]
    public function test_store_rejects_invalid_body(string $fixture, array $errorFields, bool $useFactoryProject): void
    {
        // Arrange: admin + โปรเจกต์ + งานเดิม 1 งาน (ชื่อตรงกับ requests/bad-duplicate.json ไว้ใช้กับชุดชื่อซ้ำ)
        //          อ่าน body จาก base_path("requests/$fixture.json"); ถ้า $useFactoryProject แทน project_id ด้วย id ของโปรเจกต์
        // Act:     POST /api/v1/tasks
        // Assert:  assertUnprocessable + Content-Type application/problem+json + assertJsonValidationErrors($errorFields)
        //          + assertDatabaseCount('tasks', <เท่าเดิม>)
        $this->markTestIncomplete('V1–V5 validation: ยังไม่ได้เขียน (ขั้น 10)');
    }
}
