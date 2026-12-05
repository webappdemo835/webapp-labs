<?php

namespace Tests\Feature\Api;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\Support\ActsAsApiUser;
use Tests\TestCase;

/**
 * F2–F5 — CRUD ของ /api/v1/tasks (ขั้น 9)
 * กติกา: 1 identity ต่อ 1 test method · ใช้ factory ล้วน (ไม่ใช้ seed) · ไม่เดาเลข id
 * รหัสผ่านของผู้ใช้จาก UserFactory คือ "password" (คนละค่ากับรหัสสาธิตของ seeder)
 */
#[Group('api')]
class TaskCrudTest extends TestCase
{
    use ActsAsApiUser;
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    /** อ่าน body จากไฟล์ใน requests/ ชุดเดียวกับที่ Postman และ curl.exe ใช้ */
    private function requestBody(string $name): array
    {
        return json_decode(file_get_contents(base_path("requests/$name.json")), true);
    }

    /** F2 index */
    public function test_index_filters_by_status(): void
    {
        // Arrange: งาน doing 2 งาน + todo 1 งานในโปรเจกต์เดียว
        $admin = $this->admin();
        $project = Project::factory()->create();
        Task::factory()->count(2)->doing()->for($project)->create();
        Task::factory()->for($project)->create();

        // Act
        $response = $this->asApiUser($admin)
            ->getJson('/api/v1/tasks?status=doing');

        // Assert
        $response->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJson(fn (AssertableJson $json) => $json
                ->has('data', 2, fn (AssertableJson $task) => $task
                    ->where('status', 'doing')
                    ->whereType('id', 'integer')
                    ->etc())
                ->etc());
    }

    /** F3 store */
    public function test_store_creates_task(): void
    {
        // Arrange: body จาก requests/new-task.json แทน project_id และ assignee_id ด้วย id จาก factory
        $admin = $this->admin();
        $project = Project::factory()->create();
        $assignee = User::factory()->create();
        $body = ['project_id' => $project->id, 'assignee_id' => $assignee->id] + $this->requestBody('new-task');

        // Act
        $response = $this->asApiUser($admin)->postJson('/api/v1/tasks', $body);

        // Assert: 201 + Location ชี้ไปที่งานใหม่ + แถวในฐานตรงกับที่ส่ง
        $response->assertCreated()
            ->assertHeader('Location')
            ->assertJsonPath('data.title', $body['title'])
            ->assertJsonPath('data.status', 'todo');
        $id = $response->json('data.id');
        $this->assertStringEndsWith("/api/v1/tasks/$id", $response->headers->get('Location'));
        $this->assertDatabaseHas('tasks', [
            'id' => $id,
            'project_id' => $project->id,
            'title' => $body['title'],
            'assignee_id' => $assignee->id,
            'status' => 'todo',
        ]);
    }

    /** F4 update */
    public function test_update_renames_task(): void
    {
        $admin = $this->admin();
        $task = Task::factory()->create();
        $body = $this->requestBody('patch-rename');

        $response = $this->asApiUser($admin)
            ->patchJson("/api/v1/tasks/{$task->id}", $body);

        $response->assertOk()
            ->assertJsonPath('data.id', $task->id)
            ->assertJsonPath('data.title', $body['title']);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => $body['title']]);
    }

    /** F5 destroy */
    public function test_destroy_deletes_task(): void
    {
        $admin = $this->admin();
        $task = Task::factory()->create();

        $response = $this->asApiUser($admin)
            ->deleteJson("/api/v1/tasks/{$task->id}");

        // 204 ไม่มี body: ตรวจ status และไม่มีเนื้อหา ไม่ตรวจ JSON
        $response->assertNoContent();
        $this->assertModelMissing($task);
    }
}
