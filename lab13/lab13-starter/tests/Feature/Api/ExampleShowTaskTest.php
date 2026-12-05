<?php

namespace Tests\Feature\Api;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F1 — ตัวอย่างที่ผ่านตั้งแต่แจก: GET /api/v1/tasks/{id} ด้วย Basic ของ admin
 * อ่านทีละบรรทัดในขั้น 7 แล้วเพิ่ม assertion ของตนเองในขั้น 8
 */
class ExampleShowTaskTest extends TestCase
{
    // เทสต์แรกของการรันแต่ละครั้งสั่ง migrate:fresh กับ taskboard13_test (หลังผ่านด่านใน TestCase)
    // แล้วครอบทุก test method ด้วย transaction ที่ rollback เมื่อจบ
    use RefreshDatabase;

    public function test_show_returns_task_for_admin(): void
    {
        // Arrange: admin 1 คน (UserFactory ตั้งรหัสผ่าน "password") + งาน 1 งานจาก TaskFactory
        $admin = User::factory()->create(['role' => 'admin']);
        $task = Task::factory()->create();

        // Act: ส่ง Basic ของ admin แบบเดียวกับผู้เรียกจริง (API นี้ stateless — actingAs() ใช้ไม่ได้)
        $response = $this->withBasicAuth($admin->email, 'password')
            ->getJson("/api/v1/tasks/{$task->id}");

        // Assert: id มาจากโมเดลที่ factory คืนมา ไม่เดาเลข id เอง
        $response->assertOk()
            ->assertJsonPath('data.id', $task->id)
            ->assertJsonPath('data.title', $task->title);

        // ขั้น 8 (F1): เพิ่ม assertion ของตนเองอย่างน้อย 1 รายการต่อท้าย $response เช่น
        //   assertJsonPath('data.status', ...)  หรือ  assertJsonStructure(['data' => [...]])
    }
}
