<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A1–A8 และ C1 — การยืนยันตัวตนและสิทธิ์ของ /api/v1/tasks (ขั้น 11)
 * ในคาบ: A1, A2, A3, A6, A8 · หลังคาบ: A4, A5, A7, C1 (และ M1: ลบ ->can('delete', 'task') ชั่วคราวแล้วดูว่า A5 ตก)
 * กติกา: 1 identity ต่อ 1 test method · เทสต์ "ไม่มี credential" อยู่ใน method ของตัวเอง
 * withBasicAuth() ตั้ง header ค้างไว้ทั้ง test method — ถ้าจำเป็นต้องสลับผู้ใช้ให้เรียกใหม่ทุกคำขอ
 */
class TaskAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /** A1 ไม่มี credential → 401 */
    public function test_a1_without_credentials_gets_401(): void
    {
        // Act: GET /api/v1/tasks โดยไม่เรียก withBasicAuth
        // Assert: assertUnauthorized + assertHeader('WWW-Authenticate', 'Basic realm="taskboard"')
        $this->markTestIncomplete('A1: ยังไม่ได้เขียน (ขั้น 11)');
    }

    /** A2 guest แก้งาน → 403 */
    public function test_a2_guest_cannot_update_task(): void
    {
        // Arrange: ผู้ใช้ role guest + งาน 1 งาน; Act: PATCH ด้วย requests/patch-guest.json
        // Assert: assertForbidden + ชื่องานในฐานไม่เปลี่ยน
        $this->markTestIncomplete('A2: ยังไม่ได้เขียน (ขั้น 11)');
    }

    /** A3 member แก้งานที่คนอื่นรับผิดชอบ → 403 */
    public function test_a3_member_cannot_update_task_of_other_member(): void
    {
        // Arrange: member 2 คน + งานที่ assignedTo(คนที่สอง); Act: คนแรก PATCH ด้วย requests/patch-rename.json
        // Assert: assertForbidden + ชื่องานในฐานไม่เปลี่ยน
        $this->markTestIncomplete('A3: ยังไม่ได้เขียน (ขั้น 11)');
    }

    /** A4 member แก้งานที่ตนรับผิดชอบ → 200 (หลังคาบ) */
    public function test_a4_member_can_update_own_task(): void
    {
        // Arrange: member + งานที่ assignedTo(member คนนี้); Act: PATCH ด้วย requests/patch-rename.json
        // Assert: assertOk + ชื่อใหม่ + assignee_id ในคำตอบเป็น id ของ member คนนี้
        $this->markTestIncomplete('A4: ทำหลังคาบ');
    }

    /** A5 member ลบงาน → 403 (หลังคาบ) */
    public function test_a5_member_cannot_delete_task(): void
    {
        // Arrange: member + งานที่ assignedTo(member คนนี้); Act: DELETE
        // Assert: assertForbidden + งานยังอยู่ (assertModelExists)
        $this->markTestIncomplete('A5: ทำหลังคาบ');
    }

    /** A6 admin ลบงาน → 204 */
    public function test_a6_admin_can_delete_task(): void
    {
        // Arrange: admin + งาน 1 งาน; Act: DELETE
        // Assert: assertNoContent + assertModelMissing
        $this->markTestIncomplete('A6: ยังไม่ได้เขียน (ขั้น 11)');
    }

    /** A7 ไม่มี credential + id ที่ไม่มีจริง → 401 ไม่ใช่ 404 (หลังคาบ) */
    public function test_a7_without_credentials_missing_id_gets_401_not_404(): void
    {
        // Arrange: หา id ที่ไม่มีในตาราง (ไม่เดาเลข); Act: GET /api/v1/tasks/{id} โดยไม่ส่ง credential
        // Assert: assertUnauthorized (ไม่บอกคนนอกว่ามีงาน id นี้หรือไม่)
        $this->markTestIncomplete('A7: ทำหลังคาบ');
    }

    /** A8 actingAs() กับ API ที่ใช้ Basic แบบ stateless → 401 */
    public function test_a8_acting_as_does_not_pass_basic_auth(): void
    {
        // Arrange: admin; Act: actingAs($admin)->getJson('/api/v1/tasks')
        // Assert: assertUnauthorized — ลองตอบ: ทำไม
        $this->markTestIncomplete('A8: ยังไม่ได้เขียน (ขั้น 11)');
    }

    /** C1 PATCH สถานะข้ามขั้น todo → done → 409 (หลังคาบ) */
    public function test_c1_status_skip_returns_409(): void
    {
        // Arrange: admin + งาน todo + Notification::fake(); Act: PATCH ด้วย requests/patch-skip.json
        // Assert: assertConflict + Content-Type application/problem+json + สถานะยัง todo และชื่อไม่เปลี่ยน
        $this->markTestIncomplete('C1: ทำหลังคาบ');
    }
}
