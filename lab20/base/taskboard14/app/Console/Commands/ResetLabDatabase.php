<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\ChecksLabDatabase;
use Illuminate\Console\Command;

/**
 * รีเซ็ตฐานข้อมูลของ Lab (migrate:fresh --seed) แบบมีด่านตรวจก่อน — ใช้แทนการพิมพ์ migrate:fresh เอง
 * migrate:fresh ลบทุกตารางของฐานที่ต่ออยู่ จึงต้องแน่ใจก่อนว่าต่ออยู่กับฐานของ Lab เท่านั้น (ด่านอยู่ใน Concerns/ChecksLabDatabase)
 * เรียกผ่าน  composer reset-db  (สั่ง config:clear ให้ก่อน) — ใช้อย่างเดียว ไม่ต้องแก้ไฟล์นี้
 */
class ResetLabDatabase extends Command
{
    use ChecksLabDatabase;

    protected $signature = 'lab:reset-db';

    protected $description = 'ลบและสร้างฐาน Lab ใหม่พร้อมข้อมูลตั้งต้น หลังตรวจว่าต่อฐาน/role/host ถูกตัว';

    public function handle(): int
    {
        $problems = $this->labDatabaseProblems();

        if ($problems !== []) {
            $this->error('หยุดก่อน migrate:fresh: '.implode(' | ', $problems));

            return self::FAILURE;
        }

        $this->info('ตรวจแล้ว: db='.self::ALLOWED_DB.' user='.self::ALLOWED_ROLE.' host=127.0.0.1');

        return $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
    }
}
