<?php

namespace Tests\Feature\Api;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Illuminate\Support\Facades\Notification;
use Tests\Support\ActsAsApiUser;
use Tests\TestCase;

/**
 * A1–A8 และ C1 — การยืนยันตัวตนและสิทธิ์ของ /api/v1/tasks (ขั้น 11)
 * กติกา: 1 identity ต่อ 1 test method · เทสต์ "ไม่มี credential" อยู่ใน method ของตัวเอง
 * asApiUser() (Sanctum::actingAs) ตั้งผู้ใช้ค้างไว้ทั้ง test method — สลับผู้ใช้ = เรียกใหม่ก่อนคำขอนั้น
 * (2.0.0: เดิมใช้ Basic — ชั้น ability กับ Policy แยกพิสูจน์ใน TaskPolicyApiTest, token จริงใน TokenLifecycleTest)
 * M1 (หลังคาบ): ลบ ->can('delete', 'task') ใน routes/api.php ชั่วคราว → A5 ต้องตก → ใส่กลับแล้วผ่าน
 */
#[Group('api')]
class TaskAuthorizationTest extends TestCase
{
    use ActsAsApiUser;
    use RefreshDatabase;

    private function body(string $name): array
    {
        return json_decode(file_get_contents(base_path("requests/$name.json")), true);
    }

    /** A1 ไม่มี credential → 401 */
    public function test_a1_without_credentials_gets_401(): void
    {
        $response = $this->getJson('/api/v1/tasks');

        $response->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer')
            ->assertHeader('Content-Type', 'application/problem+json');
    }

    /** A2 guest แก้งาน → 403 */
    public function test_a2_guest_cannot_update_task(): void
    {
        $guest = User::factory()->create(['role' => 'guest']);
        $task = Task::factory()->create();

        $response = $this->asApiUser($guest)
            ->patchJson("/api/v1/tasks/{$task->id}", $this->body('patch-guest'));

        $response->assertForbidden();
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => $task->title]);
    }

    /** A3 member แก้งานที่คนอื่นรับผิดชอบ → 403 */
    public function test_a3_member_cannot_update_task_of_other_member(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $other = User::factory()->create(['role' => 'member']);
        $task = Task::factory()->assignedTo($other)->create();

        $response = $this->asApiUser($member)
            ->patchJson("/api/v1/tasks/{$task->id}", $this->body('patch-rename'));

        $response->assertForbidden();
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => $task->title]);
    }

    /** A4 member แก้งานที่ตนรับผิดชอบ → 200 */
    public function test_a4_member_can_update_own_task(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $task = Task::factory()->assignedTo($member)->create();
        $body = $this->body('patch-rename');

        $response = $this->asApiUser($member)
            ->patchJson("/api/v1/tasks/{$task->id}", $body);

        // ยืนยัน identity ที่ใช้จริงจากคำตอบ: งานนี้เป็นของ member คนนี้
        $response->assertOk()
            ->assertJsonPath('data.title', $body['title'])
            ->assertJsonPath('data.assignee_id', $member->id);
    }

    /** A5 member ลบงาน → 403 (เป้าของ M1) */
    public function test_a5_member_cannot_delete_task(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $task = Task::factory()->assignedTo($member)->create();

        $response = $this->asApiUser($member)
            ->deleteJson("/api/v1/tasks/{$task->id}");

        $response->assertForbidden();
        $this->assertModelExists($task);
    }

    /** A6 admin ลบงาน → 204 */
    public function test_a6_admin_can_delete_task(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $task = Task::factory()->create();

        $response = $this->asApiUser($admin)
            ->deleteJson("/api/v1/tasks/{$task->id}");

        $response->assertNoContent();
        $this->assertModelMissing($task);
    }

    /** A7 ไม่มี credential + id ที่ไม่มีจริง → 401 ไม่ใช่ 404 */
    public function test_a7_without_credentials_missing_id_gets_401_not_404(): void
    {
        // id ที่ไม่มีในตาราง: มากกว่า id สูงสุดที่มีอยู่ (ไม่เดาเลข)
        $missingId = (int) Task::max('id') + 1;
        $this->assertDatabaseMissing('tasks', ['id' => $missingId]);

        $response = $this->getJson("/api/v1/tasks/$missingId");

        $response->assertUnauthorized();
    }

    /**
     * A8 ข้อควรระวังของเทสต์: actingAs() ของ guard web ทำให้ auth:sanctum ผ่าน → 200
     * Sanctum ลองหาผู้ใช้จาก guard ใน config('sanctum.guard') = ['web'] ก่อนอ่าน Bearer token
     * และให้ TransientToken ที่ tokenCan() เป็น true ทุก ability (เส้นทาง SPA ที่ใช้คุกกี้เซสชัน)
     * คำขอจริงของ /api ไม่มีเซสชัน จึงไม่เกิดกรณีนี้ — แต่เทสต์ที่เขียน actingAs() พิสูจน์เรื่อง token/ability ไม่ได้
     * → เทสต์สิทธิ์ใช้ asApiUser() (Sanctum::actingAs พร้อม ability) ส่วนเทสต์ token ใช้ token จริง
     */
    public function test_a8_web_acting_as_passes_sanctum_in_tests_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->getJson('/api/v1/tasks');

        $response->assertOk();
    }

    /** C1 PATCH สถานะข้ามขั้น todo → done → 409 */
    public function test_c1_status_skip_returns_409(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $task = Task::factory()->create(); // todo

        $response = $this->asApiUser($admin)
            ->patchJson("/api/v1/tasks/{$task->id}", $this->body('patch-skip'));

        $response->assertConflict()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'https://example.com/problems/invalid-status-transition');
        // คำขอถูกปฏิเสธทั้งก้อน: สถานะและชื่อไม่เปลี่ยน และไม่มีการแจ้งเตือน
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'todo', 'title' => $task->title]);
        Notification::assertNothingSent();
    }
}
