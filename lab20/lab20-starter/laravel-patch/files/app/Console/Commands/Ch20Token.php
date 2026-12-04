<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** Lab 20: ออกโทเค็น Bearer ของผู้ใช้สาธิตให้สคริปต์ทดสอบ (เฉพาะ APP_ENV=local) — พิมพ์โทเค็นบรรทัดเดียว เก็บใส่ตัวแปร ห้ามแปะลงรูป/เอกสาร */
class Ch20Token extends Command
{
    protected $signature = 'ch20:token {user : id ผู้ใช้} {--read-only : ออกเฉพาะสิทธิ์อ่าน}';

    protected $description = 'ออกโทเค็นสาธิตสำหรับสคริปต์ทดสอบของ Lab 20 (เฉพาะ local)';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('ใช้ได้เฉพาะ APP_ENV=local');

            return self::FAILURE;
        }
        $user = User::query()->findOrFail((int) $this->argument('user'));
        $abilities = $this->option('read-only') ? ['tasks:read'] : ['tasks:read', 'tasks:write'];
        $this->line($user->createToken('lab20', $abilities)->plainTextToken);

        return self::SUCCESS;
    }
}
