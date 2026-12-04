<?php

namespace Tests\Feature\Api;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\ActsAsApiUser;
use Tests\TestCase;

/**
 * F1 — ตัวอย่าง: GET /api/v1/tasks/{id} ในนาม admin ที่มี token สิทธิ์ tasks:read + tasks:write (2.0.0: Bearer)
 * อ่านทีละบรรทัดในขั้น 7 แล้วเพิ่ม assertion ของตนเองในขั้น 8
 */
#[Group('api')]
class ExampleShowTaskTest extends TestCase
{
    // เทสต์แรกของการรันแต่ละครั้งสั่ง migrate:fresh กับ taskboard14_test (หลังผ่านด่านใน TestCase)
    // แล้วครอบทุก test method ด้วย transaction ที่ rollback เมื่อจบ
    use ActsAsApiUser;
    use RefreshDatabase;

    public function test_show_returns_task_for_admin(): void
    {
        // Arrange: admin 1 คน (UserFactory ตั้งรหัสผ่าน "password") + งาน 1 งานจาก TaskFactory
        $admin = User::factory()->create(['role' => 'admin']);
        $task = Task::factory()->create();

        // Act: จำลองผู้ถือ token ของ admin ด้วย Sanctum::actingAs (ผ่าน asApiUser) — เทสต์ token จริงอยู่ใน TokenLifecycleTest
        $response = $this->asApiUser($admin)
            ->getJson("/api/v1/tasks/{$task->id}");

        // Assert: id มาจากโมเดลที่ factory คืนมา ไม่เดาเลข id เอง
        $response->assertOk()
            ->assertJsonPath('data.id', $task->id)
            ->assertJsonPath('data.title', $task->title);

        // ขั้น 8 (F1): assertion ที่เพิ่มเอง — สถานะของงานใหม่และฟิลด์ครบตามสัญญา
        $response->assertJsonPath('data.status', 'todo')
            ->assertJsonStructure(['data' => ['id', 'project_id', 'title', 'status', 'assignee_id', 'due_date', 'created_at', 'updated_at']]);
    }
}
