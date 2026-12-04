<?php

namespace Tests\Feature\Auth;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\ActsAsApiUser;
use Tests\TestCase;

/**
 * ลำดับชั้นป้องกันของ /api/v1 ตรวจด้วยการรันจริง (ไม่เชื่อชื่อ alias หรือ route:list อย่างเดียว)
 * ยืนยันตัวตนก่อนหา Model: ไม่มี token + id ที่ไม่มีจริง → 401 ไม่ใช่ 404 (ไม่บอกคนนอกว่ามีงาน id นี้หรือไม่)
 * ใช้ "ไม่ส่ง token" และ token ปลอมเท่านั้น (ไม่ต้องออก token) — token ที่หมดอายุ/เพิกถอนอยู่ใน TokenLifecycleTest
 */
#[Group('auth-chain')]
class AuthChainTest extends TestCase
{
    use ActsAsApiUser;
    use RefreshDatabase;

    public function test_missing_task_without_token_gets_401_not_404(): void
    {
        $missingId = (int) Task::max('id') + 1;
        $this->assertDatabaseMissing('tasks', ['id' => $missingId]);

        $this->getJson("/api/v1/tasks/$missingId")
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer')
            ->assertHeader('Content-Type', 'application/problem+json');
    }

    public function test_existing_task_without_token_gets_same_401_without_task_data(): void
    {
        $task = Task::factory()->create(['title' => 'งานลับที่คนนอกต้องไม่เห็น']);

        $response = $this->getJson("/api/v1/tasks/{$task->id}");

        $response->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer')
            ->assertJsonMissingPath('data');
        $this->assertStringNotContainsString($task->title, $response->getContent());
    }

    public function test_made_up_bearer_token_gets_401(): void
    {
        $task = Task::factory()->create();

        $this->withToken('1|thisisnotarealtokenthisisnotarealtoken0000')
            ->getJson("/api/v1/tasks/{$task->id}")
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer')
            ->assertJsonMissingPath('data');
    }

    public function test_malformed_authorization_header_gets_401(): void
    {
        $this->withHeader('Authorization', 'Basic c29tY2hhaUBleGFtcGxlLmNvbTp4')
            ->getJson('/api/v1/tasks')
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer');
    }

    public function test_token_without_needed_ability_gets_403_problem_without_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $task = Task::factory()->create();

        $response = $this->asApiUser($admin, ['tasks:read'])
            ->deleteJson("/api/v1/tasks/{$task->id}");

        $response->assertForbidden()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('status', 403)
            ->assertJsonMissingPath('data');
        $this->assertModelExists($task);
    }

    public function test_policy_still_decides_after_ability_passes(): void
    {
        $guest = User::factory()->create(['role' => 'guest']);
        $task = Task::factory()->create();

        $this->asApiUser($guest, ['tasks:read', 'tasks:write'])
            ->deleteJson("/api/v1/tasks/{$task->id}")
            ->assertForbidden()
            ->assertJsonMissingPath('data');
        $this->assertModelExists($task);
    }
}
