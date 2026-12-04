<?php

namespace Tests\Feature\Cache;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Lab 20 ขั้น 11: แคชสรุปงานต่อสถานะ — ล้างหลัง commit ทุก mutation ที่กระทบจำนวนต่อสถานะ + rollback ไม่ทำให้แคชผิด */
#[Group('cache')]
class StatusSummaryCacheTest extends TestCase
{
    use RefreshDatabase;

    private function key(Project $p): string
    {
        return "project:{$p->id}:status-summary";
    }

    private function truth(Project $p): array
    {
        $c = DB::table('tasks')->where('project_id', $p->id)->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');

        return ['todo' => (int) ($c['todo'] ?? 0), 'doing' => (int) ($c['doing'] ?? 0), 'done' => (int) ($c['done'] ?? 0)];
    }

    private function setup2(): array
    {
        config(['lab20.slow_ms' => 0]);
        $p = Project::factory()->create();
        $u = User::factory()->create(['role' => 'member']);
        $t = Task::factory()->for($p)->assignedTo($u)->create();
        Task::factory()->for($p)->assignedTo($u)->create();

        return [$p, $t, app(TaskService::class)];
    }

    public function test_second_read_is_served_from_cache(): void
    {
        [$p, , $svc] = $this->setup2();
        $first = $svc->statusSummary($p);
        $this->assertTrue(Cache::has($this->key($p)));
        DB::table('tasks')->where('project_id', $p->id)->update(['status' => 'done']); // เปลี่ยนตรง ๆ โดยไม่ผ่าน service
        $this->assertSame($first, $svc->statusSummary($p), 'ต้องได้ค่าจากแคช (ค่าเดิม)');
        $this->assertNotSame($first, $this->truth($p));
    }

    public function test_cache_is_cleared_after_create_change_status_and_delete(): void
    {
        [$p, $t, $svc] = $this->setup2();

        $svc->statusSummary($p);
        $svc->changeStatus($t, 'doing');
        $this->assertFalse(Cache::has($this->key($p)), 'เปลี่ยนสถานะแล้วต้องล้าง');
        $this->assertSame($this->truth($p), $svc->statusSummary($p));

        $svc->create(['project_id' => $p->id, 'title' => 'งานใหม่ขั้น 11']);
        $this->assertFalse(Cache::has($this->key($p)), 'สร้างแล้วต้องล้าง');
        $this->assertSame($this->truth($p), $svc->statusSummary($p));

        $svc->delete($t->fresh());
        $this->assertFalse(Cache::has($this->key($p)), 'ลบแล้วต้องล้าง');
        $this->assertSame($this->truth($p), $svc->statusSummary($p));
    }

    public function test_changing_assignee_does_not_change_a_per_status_summary(): void
    {
        [$p, $t, $svc] = $this->setup2();
        $other = User::factory()->create(['role' => 'member']);
        $before = $svc->statusSummary($p);
        $svc->update($t, ['assignee_id' => $other->id]);
        $this->assertSame($before, $svc->statusSummary($p));
        $this->assertSame($this->truth($p), $svc->statusSummary($p));
    }

    public function test_cache_is_kept_and_correct_when_transaction_rolls_back(): void
    {
        [$p, $t, $svc] = $this->setup2();
        $before = $svc->statusSummary($p);

        DB::beginTransaction();
        $svc->changeStatus($t, 'doing');
        $this->assertTrue(Cache::has($this->key($p)), 'ยังไม่ commit ต้องยังไม่ล้าง (ไม่เช่นนั้นคำขออื่นอาจแคชสถานะก่อน commit)');
        DB::rollBack();

        $this->assertSame($before, $svc->statusSummary($p));
        $this->assertSame($this->truth($p), $svc->statusSummary($p), 'หลัง rollback แคชต้องตรงฐานข้อมูล');
    }

    public function test_cache_is_cleared_after_outer_transaction_commits(): void
    {
        [$p, $t, $svc] = $this->setup2();
        $svc->statusSummary($p);

        DB::beginTransaction();
        $svc->changeStatus($t, 'doing');
        DB::commit();

        $this->assertFalse(Cache::has($this->key($p)));
        $this->assertSame($this->truth($p), $svc->statusSummary($p));
    }
}
