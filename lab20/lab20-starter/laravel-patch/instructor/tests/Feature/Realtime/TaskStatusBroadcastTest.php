<?php

namespace Tests\Feature\Realtime;

use App\Events\TaskStatusChanged;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\ActsAsApiUser;
use Tests\TestCase;

/** Lab 20: real-time เป็นผลข้างเคียงของ PATCH — ส่งเฉพาะเมื่อสถานะเปลี่ยนสำเร็จและ commit แล้ว; Reverb ล่มไม่ทำให้ PATCH ล้ม */
#[Group('realtime')]
class TaskStatusBroadcastTest extends TestCase
{
    use ActsAsApiUser;
    use RefreshDatabase;

    private function taskFor(User $assignee, string $state = 'todo'): Task
    {
        $t = Task::factory()->for(Project::factory()->create())->assignedTo($assignee)->create();
        if ($state !== 'todo') {
            $t->forceFill(['status' => $state])->save();
        }
        return $t;
    }

    public function test_dispatches_once_to_assignee_when_status_changes(): void
    {
        Event::fake([TaskStatusChanged::class]);
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'member']);
        $task = $this->taskFor($member);

        $this->asApiUser($admin)->patchJson("/api/v1/tasks/{$task->id}", ['status' => 'doing'])->assertOk();

        Event::assertDispatchedTimes(TaskStatusChanged::class, 1);
        Event::assertDispatched(TaskStatusChanged::class, fn ($e) => $e->taskId === $task->id && $e->status === 'doing' && $e->notifyUserId === $member->id);
    }

    public function test_not_dispatched_on_409_403_or_unchanged_status(): void
    {
        Event::fake([TaskStatusChanged::class]);
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'member']);
        $other = User::factory()->create(['role' => 'member']);
        $task = $this->taskFor($member);

        $this->asApiUser($admin)->patchJson("/api/v1/tasks/{$task->id}", ['status' => 'done'])->assertStatus(409); // ข้ามขั้น
        $this->asApiUser($other)->patchJson("/api/v1/tasks/{$task->id}", ['status' => 'doing'])->assertForbidden(); // ไม่ใช่ผู้รับผิดชอบ
        $this->asApiUser($admin)->patchJson("/api/v1/tasks/{$task->id}", ['status' => 'todo'])->assertOk(); // ค่าเดิม

        Event::assertNotDispatched(TaskStatusChanged::class);
    }

    public function test_not_dispatched_when_transaction_rolls_back(): void
    {
        Event::fake([TaskStatusChanged::class]);
        $member = User::factory()->create(['role' => 'member']);
        $task = $this->taskFor($member);

        DB::beginTransaction();
        app(TaskService::class)->changeStatus($task, 'doing');
        DB::rollBack();

        Event::assertNotDispatched(TaskStatusChanged::class);
    }

    public function test_dispatched_after_outer_transaction_commits(): void
    {
        Event::fake([TaskStatusChanged::class]);
        $member = User::factory()->create(['role' => 'member']);
        $task = $this->taskFor($member);

        DB::beginTransaction();
        app(TaskService::class)->changeStatus($task, 'doing');
        Event::assertNotDispatched(TaskStatusChanged::class); // ยังไม่ commit
        DB::commit();

        Event::assertDispatchedTimes(TaskStatusChanged::class, 1);
    }

    public function test_event_targets_only_private_channel_and_payload_has_no_title(): void
    {
        $e = new TaskStatusChanged(7, 'doing', 2);

        $this->assertSame('task.status.changed', $e->broadcastAs());
        $this->assertCount(1, $e->broadcastOn());
        $this->assertSame('private-App.Models.User.2', $e->broadcastOn()[0]->name);
        $this->assertSame(['task_id' => 7, 'status' => 'doing'], $e->broadcastWith());
    }

    public function test_patch_still_succeeds_when_reverb_is_down(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.options.host' => '127.0.0.1',
            'broadcasting.connections.reverb.options.port' => 1, // ไม่มีใครฟังพอร์ตนี้
            'broadcasting.connections.reverb.options.scheme' => 'http',
            'broadcasting.connections.reverb.options.useTLS' => false,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'member']);
        $task = $this->taskFor($member);

        $this->asApiUser($admin)->patchJson("/api/v1/tasks/{$task->id}", ['status' => 'doing'])->assertOk();

        $this->assertSame('doing', $task->fresh()->status); // บันทึกแล้วจริง
    }
}
