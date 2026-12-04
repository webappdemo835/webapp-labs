<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Notifications\TaskDueSoon;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * เตือนผู้รับผิดชอบงานที่ครบกำหนด "พรุ่งนี้" (นับเป็นเวลาไทย) และยังไม่ done
 * ไม่ส่งซ้ำในการทำงานปกติ: จองแถวแบบอะตอม → ส่งเข้าคิว → worker ส่งถึง Mailpit
 */
class RemindDueTasks extends Command
{
    protected $signature = 'tasks:remind-due {--date= : วันที่ใช้แทน "วันนี้" (ปปปป-ดด-วว) สำหรับทดสอบ}';

    protected $description = 'เตือนผู้รับผิดชอบงานที่ครบกำหนดพรุ่งนี้และยังไม่เสร็จ';

    public function handle(): int
    {
        // timezone() ใน routes/console.php กำหนดแค่เวลาที่สั่งรัน — "วันนี้" ต้องคำนวณเป็นเวลาไทยเอง
        // --date รับเฉพาะวันที่จริงรูปแบบ ปปปป-ดด-วว (ไม่ใช้ parse() ที่รับข้อความเวลาแบบอื่นและเขตเวลาในข้อความได้)
        $date = $this->option('date');
        $today = CarbonImmutable::now('Asia/Bangkok');
        if ($date !== null) {
            try {
                $today = CarbonImmutable::createFromFormat('!Y-m-d', $date, 'Asia/Bangkok');
            } catch (Throwable) {
                $today = null;
            }
            // เทียบกลับกับข้อความเดิม + ปีในช่วงเดียวกับกฎของ due_date (ปี 0000 ผ่านรูปแบบได้ แต่ PostgreSQL ไม่รับ)
            if (! $today || $today->format('Y-m-d') !== $date
                || $today->year < 2000 || $today->year > 2099) {
                $this->error('--date ต้องเป็นวันที่แบบ ปปปป-ดด-วว ปี 2000–2099 เช่น 2026-12-04');

                return self::INVALID;
            }
        }
        $tomorrow = $today->addDay()->toDateString();

        $tasks = Task::with('assignee')
            ->where('due_date', $tomorrow)
            ->where('status', '!=', 'done')
            ->whereNotNull('assignee_id')
            ->whereNull('due_reminded_at')
            ->orderBy('id')
            ->get();

        $queued = 0;
        foreach ($tasks as $task) {
            // (1) จอง: แก้ได้ 1 แถวจึงทำต่อ — สองโปรเซสจองงานเดียวกันไม่ได้
            //     ค่าจองคือเวลาระดับวินาที ใช้แยก "ค่าที่ตัวเองจอง" ได้ไม่สมบูรณ์ ถ้าในวินาทีเดียวกันมีผู้ล้างค่าแล้วจองใหม่
            //     (ระบบที่ต้องรับประกันความเป็นเจ้าของใช้รหัสจองที่ไม่ซ้ำ เช่น UUID ในคอลัมน์แยก — นอกขอบเขตการบ้าน)
            //     ตรวจเงื่อนไขที่เลือกมาซ้ำ งานที่ถูกแก้หลัง SELECT (เลื่อนวัน, done, เปลี่ยนผู้รับผิดชอบ) จึงไม่ถูกจอง
            $marker = now();
            $claimed = DB::table('tasks')
                ->where('id', $task->id)
                ->whereNull('due_reminded_at')
                ->where('due_date', $tomorrow)
                ->where('status', '!=', 'done')
                ->where('assignee_id', $task->assignee_id)
                ->update(['due_reminded_at' => $marker]);
            if ($claimed !== 1) {
                continue;
            }

            // (2) ส่งเข้าคิว — ล้มเมื่อไรคืนค่าจอง (เฉพาะค่าที่โปรเซสนี้จองไว้) + report()
            //     รันคำสั่งของวันเดียวกันซ้ำจึงเตือนได้อีก แต่รอบ 08:00 วันถัดไปเลือกงานที่ครบกำหนดวันถัดไป
            //     งานนี้จึงไม่ถูกลองใหม่เอง (ดูข้อจำกัดใน README)
            try {
                $task->assignee->notify(new TaskDueSoon($task->title, $tomorrow));
                $queued++;
                $this->line("เข้าคิว: งาน #{$task->id} \"{$task->title}\" → {$task->assignee->email}");
            } catch (Throwable $e) {
                DB::table('tasks')
                    ->where('id', $task->id)
                    ->where('due_reminded_at', $marker)
                    ->update(['due_reminded_at' => null]);
                report($e);
                $this->error("ส่งเข้าคิวไม่สำเร็จ: งาน #{$task->id} (คืนค่าจองแล้ว)");
            }
        }

        $this->info("ครบกำหนด {$tomorrow}: ส่งเตือนเข้าคิว {$queued} งาน");

        return self::SUCCESS;
    }
}
