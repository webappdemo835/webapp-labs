<?php

namespace Tests\Feature\Api;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Spectator\Spectator;
use Tests\Support\ActsAsApiUser;
use Tests\TestCase;

/**
 * Contract Testing ด้วย Spectator — ตรวจคำขอ/คำตอบเทียบ public/docs/openapi.yaml (OpenAPI 3.1.2)
 * ตัวอย่างประกอบบรรยาย (ไม่อยู่ในงาน Lab): ใช้ได้กับสัญญาของวิชานี้ ไม่ได้ยืนยันว่ารองรับ OpenAPI 3.1 ทุกความสามารถ
 * assertStatus() ก่อนทุกครั้ง: ถ้า status ผิด จะตกเป็น assertion ของ Laravel ที่อ่านง่าย (Spectator รายงาน status ผิดเป็น ErrorException)
 * กติกา 2 แกน: assertValidResponse(status) ทุกกรณี; assertValidRequest() เฉพาะคำขอที่ตรงสัญญา
 *   (แม้ผลทางธุรกิจเป็น 403/404/409) — ไม่เรียกกับคำขอที่ตั้งใจผิดสัญญา (ชื่อว่าง, JSON พัง, Content-Type ผิด, ไม่ส่ง credential)
 */
#[Group('api')]
class TaskContractTest extends TestCase
{
    use ActsAsApiUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Spectator::using('openapi.yaml');
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_list_200_matches_contract(): void
    {
        Task::factory()->count(2)->create();
        $admin = $this->user('admin');

        $this->asApiUser($admin)->getJson('/api/v1/tasks?per_page=5')
            ->assertStatus(200)->assertValidRequest()->assertValidResponse(200);
    }

    public function test_show_200_with_null_due_date_matches_contract(): void
    {
        $task = Task::factory()->create(['due_date' => null]);
        $admin = $this->user('admin');

        $this->asApiUser($admin)->getJson("/api/v1/tasks/{$task->id}")
            ->assertStatus(200)->assertValidRequest()->assertValidResponse(200);
    }

    public function test_create_201_matches_contract(): void
    {
        $task = Task::factory()->create(); // ใช้โปรเจกต์ของงานนี้
        $admin = $this->user('admin');

        $this->asApiUser($admin)
            ->postJson('/api/v1/tasks', ['project_id' => $task->project_id, 'title' => 'งานทดสอบสัญญา'])
            ->assertStatus(201)->assertValidRequest()->assertValidResponse(201);
    }

    public function test_update_200_matches_contract(): void
    {
        $task = Task::factory()->create();
        $admin = $this->user('admin');

        $this->asApiUser($admin)
            ->patchJson("/api/v1/tasks/{$task->id}", ['title' => 'ชื่อใหม่ตามสัญญา'])
            ->assertStatus(200)->assertValidRequest()->assertValidResponse(200);
    }

    public function test_delete_204_matches_contract(): void
    {
        $task = Task::factory()->create();
        $admin = $this->user('admin');

        $this->asApiUser($admin)->deleteJson("/api/v1/tasks/{$task->id}")
            ->assertStatus(204)->assertValidRequest()->assertValidResponse(204);
    }

    /** คำขอผิดสัญญา (สัญญาบังคับ Bearer) → ตรวจเฉพาะคำตอบ */
    public function test_401_response_matches_contract(): void
    {
        $this->getJson('/api/v1/tasks')->assertValidResponse(401);
    }

    /** คำขอตรงสัญญา แต่ผลทางธุรกิจคือ 403 → ตรวจทั้งคำขอและคำตอบ */
    public function test_403_matches_contract(): void
    {
        $member = $this->user('member');
        $task = Task::factory()->create(); // ไม่มีผู้รับผิดชอบ → member แก้ไม่ได้

        $this->asApiUser($member)
            ->patchJson("/api/v1/tasks/{$task->id}", ['title' => 'member แก้งานคนอื่น'])
            ->assertStatus(403)->assertValidRequest()->assertValidResponse(403);
    }

    public function test_404_matches_contract(): void
    {
        $admin = $this->user('admin');
        $missingId = (int) Task::max('id') + 1;

        $this->asApiUser($admin)->getJson("/api/v1/tasks/$missingId")
            ->assertStatus(404)->assertValidRequest()->assertValidResponse(404);
    }

    public function test_409_matches_contract(): void
    {
        $admin = $this->user('admin');
        $task = Task::factory()->create(); // todo

        $this->asApiUser($admin)
            ->patchJson("/api/v1/tasks/{$task->id}", ['status' => 'done'])
            ->assertStatus(409)->assertValidRequest()->assertValidResponse(409);
    }

    /** คำขอผิดสัญญา (title ว่าง) → ตรวจเฉพาะคำตอบ 422 */
    public function test_422_response_matches_contract(): void
    {
        $task = Task::factory()->create();
        $admin = $this->user('admin');

        $this->asApiUser($admin)
            ->postJson('/api/v1/tasks', ['project_id' => $task->project_id, 'title' => ''])
            ->assertStatus(422)->assertValidResponse(422);
    }

    /** คำขอผิดสัญญา (JSON พัง) → ตรวจเฉพาะคำตอบ 400 */
    public function test_400_response_matches_contract(): void
    {
        $admin = $this->user('admin');

        // call() ส่ง body ดิบได้; ผู้ใช้ของ API ตั้งด้วย asApiUser() (Sanctum::actingAs) ไม่ต้องใส่ Authorization เอง
        $this->asApiUser($admin)->call('POST', '/api/v1/tasks', [], [], [], [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
            ], '{"project_id": 1, "title": "ขาดวงเล็บปิด"')
            ->assertStatus(400)->assertValidResponse(400);
    }

    /** คำขอผิดสัญญา (Content-Type ไม่ใช่ application/json) → ตรวจเฉพาะคำตอบ 415 */
    public function test_415_response_matches_contract(): void
    {
        $admin = $this->user('admin');

        // call() ส่ง body ดิบได้; ผู้ใช้ของ API ตั้งด้วย asApiUser() (Sanctum::actingAs) ไม่ต้องใส่ Authorization เอง
        $this->asApiUser($admin)->call('POST', '/api/v1/tasks', [], [], [], [
                'CONTENT_TYPE' => 'text/plain',
                'HTTP_ACCEPT' => 'application/json',
            ], '{"project_id": 1, "title": "ส่งเป็น text/plain"}')
            ->assertStatus(415)->assertValidResponse(415);
    }
}
