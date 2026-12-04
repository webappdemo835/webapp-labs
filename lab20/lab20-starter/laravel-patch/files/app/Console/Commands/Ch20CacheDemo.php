<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Services\TaskService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Lab 20 ขั้น 11: วัด miss/hit ของสรุปงานต่อสถานะ และดูว่าแคชค้างหลังเปลี่ยนสถานะหรือไม่ */
class Ch20CacheDemo extends Command
{
    protected $signature = 'ch20:cache-demo {project=1 : id โปรเจกต์} {--mutate : เปลี่ยนสถานะงานหนึ่งงาน (todo→doing) แล้วอ่านสรุปอีกครั้ง}';

    protected $description = 'วัดเวลาอ่านสรุปงานต่อสถานะ (miss กับ hit) ของ Lab 20 ขั้น 11';

    public function handle(TaskService $service): int
    {
        $project = Project::query()->findOrFail((int) $this->argument('project'));
        cache()->forget("project:{$project->id}:status-summary");

        $t = microtime(true);
        $first = $service->statusSummary($project);
        $missMs = (int) round((microtime(true) - $t) * 1000);

        $t = microtime(true);
        $second = $service->statusSummary($project);
        $hitMs = (int) round((microtime(true) - $t) * 1000);

        $this->line(sprintf('miss=%d ms  hit=%d ms  same=%s  value=%s', $missMs, $hitMs, $first === $second ? 'yes' : 'no', json_encode($second)));
        $this->line('slow_ms(simulated)='.(int) config('lab20.slow_ms', 0).' store='.config('cache.default'));

        if ($this->option('mutate')) {
            $task = $project->tasks()->where('status', 'todo')->orderBy('id')->first();
            if ($task === null) {
                $this->error('ไม่มีงานสถานะ todo ให้เปลี่ยน — รัน composer reset-db แล้วลองใหม่');

                return self::FAILURE;
            }
            $service->changeStatus($task, 'doing');
            $cached = $service->statusSummary($project);
            $truth = DB::table('tasks')->where('project_id', $project->id)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status')->all();
            $this->line('หลังเปลี่ยนงาน #'.$task->id.': แคช='.json_encode($cached).' ฐานข้อมูล='.json_encode($truth));
            $this->line($cached == array_replace(['todo' => 0, 'doing' => 0, 'done' => 0], array_map('intval', $truth)) ? 'ผล: ตรงกับฐานข้อมูล' : 'ผล: แคชค้าง (ไม่ตรงกับฐานข้อมูล)');
        }

        return self::SUCCESS;
    }
}
