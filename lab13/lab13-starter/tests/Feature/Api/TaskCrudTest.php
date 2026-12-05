<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F2–F5 — CRUD ของ /api/v1/tasks (ขั้น 9): เขียนเนื้อ method ทั้งหมด แล้วลบ markTestIncomplete()
 * กติกา: 1 identity ต่อ 1 test method · ใช้ factory ล้วน (ไม่ใช้ seed) · ไม่เดาเลข id
 * รหัสผ่านของผู้ใช้จาก UserFactory คือ "password" (คนละค่ากับรหัสสาธิตของ seeder)
 */
class TaskCrudTest extends TestCase
{
    use RefreshDatabase;

    /** F2 index */
    public function test_index_filters_by_status(): void
    {
        // Arrange: admin 1 คน + โปรเจกต์ 1 โปรเจกต์ + งาน doing 2 งาน และ todo 1 งาน (factory states)
        // Act:     GET /api/v1/tasks?status=doing ด้วย withBasicAuth ของ admin
        // Assert:  assertOk + assertJsonPath('meta.total', 2) + AssertableJson ว่าทุกรายการใน data มี status = doing
        $this->markTestIncomplete('F2 index: ยังไม่ได้เขียน (ขั้น 9)');
    }

    /** F3 store */
    public function test_store_creates_task(): void
    {
        // Arrange: admin + โปรเจกต์ + body จาก requests/new-task.json (แทน project_id และ assignee_id ด้วย id จาก factory)
        // Act:     POST /api/v1/tasks ด้วย postJson
        // Assert:  assertCreated + assertHeader('Location') + ชื่อใน data.title + assertDatabaseHas('tasks', [...])
        $this->markTestIncomplete('F3 store: ยังไม่ได้เขียน (ขั้น 9)');
    }

    /** F4 update */
    public function test_update_renames_task(): void
    {
        // Arrange: admin + งาน 1 งาน + body จาก requests/patch-rename.json
        // Act:     PATCH /api/v1/tasks/{id} ด้วย patchJson
        // Assert:  assertOk + data.title เป็นชื่อใหม่ + assertDatabaseHas
        $this->markTestIncomplete('F4 update: ยังไม่ได้เขียน (ขั้น 9)');
    }

    /** F5 destroy */
    public function test_destroy_deletes_task(): void
    {
        // Arrange: admin + งาน 1 งาน
        // Act:     DELETE /api/v1/tasks/{id} ด้วย deleteJson
        // Assert:  assertNoContent (204 ไม่มี body) + assertModelMissing($task)
        $this->markTestIncomplete('F5 destroy: ยังไม่ได้เขียน (ขั้น 9)');
    }
}
