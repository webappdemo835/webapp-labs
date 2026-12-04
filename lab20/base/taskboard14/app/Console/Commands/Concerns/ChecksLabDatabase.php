<?php

namespace App\Console\Commands\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * ด่านตรวจก่อนคำสั่งที่ลบ/เขียนข้อมูลของ Lab (lab:reset-db, demo:tokens) — ใช้อย่างเดียว ไม่ต้องแก้ไฟล์นี้
 * ต้องเป็น APP_ENV=local, config ไม่ถูก cache, connection pgsql, host 127.0.0.1, ฐาน taskboard14, role taskboard14_app, ไม่ใช่ superuser
 */
trait ChecksLabDatabase
{
    public const ALLOWED_DB = 'taskboard14';

    public const ALLOWED_ROLE = 'taskboard14_app';

    public const ALLOWED_HOSTS = ['127.0.0.1'];

    /** @return list<string> รายการปัญหา (ว่าง = ผ่าน) */
    protected function labDatabaseProblems(): array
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

        return $problems;
    }
}
