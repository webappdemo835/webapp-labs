<?php

namespace Tests\Feature\Api;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ActsAsApiUser;
use Tests\TestCase;

/**
 * V1–V5 — POST /api/v1/tasks ที่ข้อมูลไม่ผ่านการตรวจ → 422 และจำนวนงานในฐานไม่เปลี่ยน (ขั้น 10)
 * provider เป็น public static และคืนแค่ค่าธรรมดา (ชื่อไฟล์ใน requests/, ฟิลด์ที่คาดว่าผิด, ตัวเลือก true/false)
 * PHPUnit เรียก provider ก่อนแอป Laravel พร้อม → ห้ามเรียก factory, base_path(), config() ใน provider
 * อ่านไฟล์ JSON และสร้างโมเดลภายใน test method เท่านั้น
 */
#[Group('api')]
class TaskValidationTest extends TestCase
{
    use ActsAsApiUser;
    use RefreshDatabase;

    /** 'ชื่อชุด' => [ชื่อไฟล์ใน requests/ (ไม่มี .json), [ฟิลด์ที่คาดใน errors], ใช้ project_id จาก factory หรือไม่] */
    public static function invalidTaskBodies(): array
    {
        return [
            'V1 ชื่อว่าง' => ['bad-empty-title', ['title'], true],
            'V2 ชื่อยาว 101 ตัว' => ['bad-long-title', ['title'], true],
            'V3 โปรเจกต์ไม่มีจริง' => ['bad-project', ['project_id'], false],
            'V4 ชื่อซ้ำในโปรเจกต์เดียวกัน' => ['bad-duplicate', ['title'], true],
            'V5 ส่งฟิลด์ status มาเอง' => ['bad-status', ['status'], true],
        ];
    }

    #[DataProvider('invalidTaskBodies')]
    public function test_store_rejects_invalid_body(string $fixture, array $errorFields, bool $useFactoryProject): void
    {
        // Arrange: admin + โปรเจกต์ + งานเดิม 1 งานที่ชื่อตรงกับ requests/bad-duplicate.json (ใช้กับ V4)
        $admin = User::factory()->create(['role' => 'admin']);
        $project = Project::factory()->create();
        $duplicate = json_decode(file_get_contents(base_path('requests/bad-duplicate.json')), true);
        Task::factory()->for($project)->create(['title' => $duplicate['title']]);

        $body = json_decode(file_get_contents(base_path("requests/$fixture.json")), true);
        if ($useFactoryProject) {
            $body['project_id'] = $project->id;
        } else {
            // V3: ยืนยันว่าโปรเจกต์ตามไฟล์ไม่มีอยู่จริงในฐานทดสอบ (ไม่ใช่เดาว่าไม่มี)
            $this->assertDatabaseMissing('projects', ['id' => $body['project_id']]);
        }

        // Act
        $response = $this->asApiUser($admin)->postJson('/api/v1/tasks', $body);

        // Assert: 422 แบบ problem+json ที่บอกฟิลด์ที่ผิด และไม่มีงานใหม่ในฐาน
        $response->assertUnprocessable()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonValidationErrors($errorFields);
        $this->assertDatabaseCount('tasks', 1);
    }
}
