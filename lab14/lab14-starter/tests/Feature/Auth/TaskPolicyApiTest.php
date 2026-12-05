<?php

namespace Tests\Feature\Auth;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\ActsAsApiUser;
use Tests\TestCase;

/**
 * สิทธิ์จริง = ability ของ token ∩ บทบาทของผู้ใช้ (Policy) — พิสูจน์ว่าสองชั้นแยกกันจริง
 * ใช้ Sanctum::actingAs (ผ่าน asApiUser) เพราะเรื่องนี้คือ "สิทธิ์" ไม่ใช่ตัวตรวจ token
 * ตารางย้ายกรณีจาก Basic: ไม่ใช่แค่ได้ 403 เท่ากัน แต่ต้องรู้ว่าชั้นไหนเป็นตัวตัด
 */
#[Group('policy')]
class TaskPolicyApiTest extends TestCase
{
    use ActsAsApiUser;
    use RefreshDatabase;

    private const READ = ['tasks:read'];

    private const READ_WRITE = ['tasks:read', 'tasks:write'];

    private function body(string $name): array
    {
        return json_decode(file_get_contents(base_path("requests/$name.json")), true);
    }

    /** (ก) admin + token อ่านอย่างเดียว → POST 403 ทั้งที่ Policy อนุญาต: ability เป็นตัวตัด */
    public function test_ability_layer_blocks_admin_with_read_only_token(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $this->assertTrue(Gate::forUser($admin)->allows('create', Task::class), 'Policy ต้องอนุญาต admin');

        $this->asApiUser($admin, self::READ)
            ->postJson('/api/v1/tasks', ['project_id' => $project->id, 'title' => 'ไม่ควรถูกสร้าง'])
            ->assertForbidden()
            ->assertHeader('Content-Type', 'application/problem+json');
        $this->assertDatabaseMissing('tasks', ['title' => 'ไม่ควรถูกสร้าง']);
    }

    /** (ข) guest + token มี ability เขียน → PATCH 403 ทั้งที่ ability อนุญาต: Policy เป็นตัวตัด */
    public function test_policy_layer_blocks_guest_with_write_token(): void
    {
        $guest = User::factory()->create(['role' => 'guest']);
        $task = Task::factory()->create();
        $this->assertFalse(Gate::forUser($guest)->allows('update', $task), 'Policy ต้องปฏิเสธ guest');

        // token มี tasks:write → ผ่านชั้น ability ไปถึง Policy (ต่างจาก token อ่านอย่างเดียวที่ถูกตัดตั้งแต่ชั้น ability)
        $this->asApiUser($guest, self::READ_WRITE)->patchJson("/api/v1/tasks/{$task->id}", $this->body('patch-guest'))
            ->assertForbidden();
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => $task->title]);
    }

    public function test_guest_with_write_token_cannot_delete(): void
    {
        $guest = User::factory()->create(['role' => 'guest']);
        $task = Task::factory()->create();

        $this->asApiUser($guest, self::READ_WRITE)->deleteJson("/api/v1/tasks/{$task->id}")->assertForbidden();
        $this->assertModelExists($task);
    }

    public function test_member_cannot_update_task_of_other_member(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $other = User::factory()->create(['role' => 'member']);
        $task = Task::factory()->assignedTo($other)->create();

        $this->asApiUser($member, self::READ_WRITE)
            ->patchJson("/api/v1/tasks/{$task->id}", $this->body('patch-rename'))
            ->assertForbidden();
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => $task->title]);
    }

    public function test_member_can_update_own_task(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $task = Task::factory()->assignedTo($member)->create();
        $body = $this->body('patch-rename');

        $this->asApiUser($member, self::READ_WRITE)
            ->patchJson("/api/v1/tasks/{$task->id}", $body)
            ->assertOk()
            ->assertJsonPath('data.title', $body['title']);
    }

    public function test_admin_with_read_write_token_can_create_and_delete(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();

        $created = $this->asApiUser($admin, self::READ_WRITE)
            ->postJson('/api/v1/tasks', ['project_id' => $project->id, 'title' => 'งานใหม่ของ admin'])
            ->assertCreated();

        $this->deleteJson('/api/v1/tasks/'.$created->json('data.id'))->assertNoContent();
    }

    public function test_guest_with_read_token_can_list_and_show(): void
    {
        $guest = User::factory()->create(['role' => 'guest']);
        $task = Task::factory()->create();

        $this->asApiUser($guest, self::READ);
        $this->getJson('/api/v1/tasks')->assertOk();
        $this->getJson("/api/v1/tasks/{$task->id}")->assertOk()->assertJsonPath('data.id', $task->id);
    }

    public function test_guest_with_read_token_cannot_post(): void
    {
        $guest = User::factory()->create(['role' => 'guest']);
        $project = Project::factory()->create();

        $this->asApiUser($guest, self::READ)
            ->postJson('/api/v1/tasks', ['project_id' => $project->id, 'title' => 'guest สร้างไม่ได้'])
            ->assertForbidden();
        $this->assertDatabaseMissing('tasks', ['title' => 'guest สร้างไม่ได้']);
    }
}
