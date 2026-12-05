<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * รีเซ็ตฐานข้อมูลของแอปจำลอง taskboard_vuln (migrate:fresh --seed) แบบมีด่านตรวจก่อน — ใช้แทนการพิมพ์ migrate:fresh เอง
 * migrate:fresh ลบทุกตารางของฐานที่ต่ออยู่ จึงต้องแน่ใจก่อนว่าต่ออยู่กับฐาน taskboard_vuln ด้วย role vulnlab_app เท่านั้น
 * เรียกผ่าน  composer reset-db  (สั่ง config:clear ให้ก่อน) — ใช้อย่างเดียว ไม่ต้องแก้ไฟล์นี้
 */
class ResetLabDatabase extends Command
{
    public const ALLOWED_DB = 'taskboard_vuln';

    public const ALLOWED_ROLE = 'vulnlab_app';

    public const ALLOWED_HOSTS = ['127.0.0.1'];

    protected $signature = 'lab:reset-db';

    protected $description = 'ลบและสร้างฐานของแอปจำลองใหม่พร้อมข้อมูลตั้งต้น หลังตรวจว่าต่อฐาน/role/host ถูกตัว';

    public function handle(): int
    {
        $connection = config('database.default');
        $config = config('database.connections.'.$connection);
        $problems = [];

        if (app()->configurationIsCached()) {
            $problems[] = 'config ถูก cache (สั่ง php artisan config:clear ก่อน)';
        }
        if (app()->environment() !== 'local') {
            $problems[] = 'APP_ENV='.app()->environment().' (ต้องเป็น local)';
        }
        if ($connection !== 'pgsql') {
            $problems[] = 'connection='.$connection.' (ต้องเป็น pgsql)';
        }
        if (! in_array($config['host'] ?? null, self::ALLOWED_HOSTS, true)) {
            $problems[] = 'host='.($config['host'] ?? '?').' (ต้องเป็น 127.0.0.1)';
        }
        if (($config['database'] ?? null) !== self::ALLOWED_DB) {
            $problems[] = 'database='.($config['database'] ?? '?').' (อนุญาตเฉพาะ '.self::ALLOWED_DB.')';
        }
        if (($config['username'] ?? null) !== self::ALLOWED_ROLE) {
            $problems[] = 'role='.($config['username'] ?? '?').' (อนุญาตเฉพาะ '.self::ALLOWED_ROLE.')';
        }

        if ($problems === []) {
            // ตรวจจากฐานที่ต่อจริง ไม่เชื่อค่าใน config อย่างเดียว
            $row = DB::selectOne('select current_database() as db, current_user as usr, (select rolsuper from pg_roles where rolname = current_user) as su');
            if ($row->db !== self::ALLOWED_DB || $row->usr !== self::ALLOWED_ROLE || $row->su) {
                $problems[] = "ต่อจริง db={$row->db} user={$row->usr} superuser=".($row->su ? 'yes' : 'no');
            }
        }

        if ($problems !== []) {
            $this->error('หยุดก่อน migrate:fresh: '.implode(' | ', $problems));

            return self::FAILURE;
        }

        $this->info('ตรวจแล้ว: db='.self::ALLOWED_DB.' user='.self::ALLOWED_ROLE.' host=127.0.0.1');

        $code = $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
        if ($code === self::SUCCESS) {
            // สรุปจำนวนแถวของข้อมูลตั้งต้น (ที่ถูกต้อง: ผู้ใช้ 3 · โปรเจกต์ 2 · งาน 5 · บันทึกส่วนตัว 2)
            $this->info(sprintf('ข้อมูลตั้งต้น: ผู้ใช้ %d · โปรเจกต์ %d · งาน %d · ความเห็น %d · บันทึกส่วนตัว %d',
                DB::table('users')->count(), DB::table('projects')->count(), DB::table('tasks')->count(),
                DB::table('comments')->count(), DB::table('private_notes')->count()));
        }

        return $code;
    }
}
