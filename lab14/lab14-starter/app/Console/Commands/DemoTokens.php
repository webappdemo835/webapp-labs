<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\ChecksLabDatabase;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * เตรียม/เก็บกวาด token สาธิตของ Postman/Newman (เขียนโดยผู้สอน — ใช้อย่างเดียว ไม่ต้องแก้)
 *
 *   php artisan demo:tokens issue    ออก token ชื่อขึ้นต้น demo- ให้ผู้ใช้ seed แล้วเขียนไฟล์ environment ภายในเครื่อง 2 ไฟล์
 *   php artisan demo:tokens revoke   ลบ token demo-* ทั้งหมด + ลบไฟล์ environment ภายในเครื่องทั้งสอง (เรียกซ้ำได้)
 *
 * ไฟล์ *.local.postman_environment.json อยู่ใน .gitignore และไม่พิมพ์ค่า token ออกจอ
 * ทำงานเฉพาะ APP_ENV=local กับฐาน taskboard14 (ด่านเดียวกับ lab:reset-db)
 * ถ้า Newman/Lab ถูกขัดจังหวะ ให้สั่ง revoke ก่อนทำอย่างอื่นต่อ
 */
class DemoTokens extends Command
{
    use ChecksLabDatabase;

    protected $signature = 'demo:tokens {action : issue หรือ revoke}';

    protected $description = 'ออก/เพิกถอน token สาธิต (demo-*) และไฟล์ environment ภายในเครื่องของ Postman';

    /** ตัวแปรใน environment → [อีเมลผู้ใช้ seed, ability, ชนิด] */
    private const TOKENS = [
        'token' => ['somchai@example.com', ['tasks:read', 'tasks:write'], 'active'],            // Bearer ระดับ collection
        'tokenAdmin' => ['somchai@example.com', ['tasks:read', 'tasks:write'], 'active'],
        'tokenMember' => ['somying@example.com', ['tasks:read', 'tasks:write'], 'active'],
        'tokenOtherMember' => ['somsak@example.com', ['tasks:read', 'tasks:write'], 'active'],
        'tokenGuest' => ['somsri@example.com', ['tasks:read'], 'active'],
        'tokenReadOnly' => ['somchai@example.com', ['tasks:read'], 'active'],                   // admin แต่ ability อ่านอย่างเดียว
        'tokenGuestWrite' => ['somsri@example.com', ['tasks:read', 'tasks:write'], 'active'],   // ออกด้วยโค้ดตรง ๆ (ฟอร์มไม่ให้ guest ขอ write)
        'tokenExpired' => ['somchai@example.com', ['tasks:read', 'tasks:write'], 'expired'],
        'tokenRevoked' => ['somchai@example.com', ['tasks:read', 'tasks:write'], 'revoked'],
    ];

    private const LOCAL_FILES = [
        'direct' => 'postman/direct.local.postman_environment.json',
        'proxy' => 'postman/proxy.local.postman_environment.json',
    ];

    public function handle(): int
    {
        $problems = $this->labDatabaseProblems();
        if ($problems !== []) {
            $this->error('หยุด: '.implode(' | ', $problems));

            return self::FAILURE;
        }

        return match ($this->argument('action')) {
            'issue' => $this->issue(),
            'revoke' => $this->revoke(),
            default => $this->invalidAction(),
        };
    }

    private function issue(): int
    {
        $this->deleteDemoTokens(); // ออกใหม่ทุกครั้ง ไม่สะสม token เก่า

        $values = [];
        foreach (self::TOKENS as $variable => [$email, $abilities, $kind]) {
            $user = User::where('email', $email)->first();
            if ($user === null) {
                $this->error("ไม่พบผู้ใช้ $email — สั่ง composer reset-db ก่อน");
                $this->deleteDemoTokens();

                return self::FAILURE;
            }

            $expiresAt = $kind === 'expired' ? now()->subDay() : now()->addDays(7);
            $new = $user->createToken('demo-'.$variable, $abilities, $expiresAt);
            if ($kind === 'revoked') {
                $new->accessToken->delete(); // ออกแล้วเพิกถอนทันที: ค่า token ยังมีในไฟล์ แต่ใช้ไม่ได้ (401)
            }
            $values[$variable] = $new->plainTextToken;
            $this->line(sprintf('  %-17s %-22s %s%s', $variable, $email, implode('+', $abilities),
                $kind === 'active' ? '' : " ($kind)"));
        }

        foreach (self::LOCAL_FILES as $template => $path) {
            $env = json_decode(File::get(base_path("postman/$template.postman_environment.json")), true);
            $env['name'] = "$template.local";
            foreach ($env['values'] as &$row) {
                if (array_key_exists($row['key'], $values)) {
                    $row['value'] = $values[$row['key']];
                }
            }
            unset($row);
            File::put(base_path($path), json_encode($env, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
            $this->line("  เขียนไฟล์ $path (อยู่ใน .gitignore)");
        }

        $this->info('ออก token สาธิต '.count($values).' ตัวแล้ว (ไม่แสดงค่า) — จบงานแล้วสั่ง php artisan demo:tokens revoke');

        return self::SUCCESS;
    }

    private function revoke(): int
    {
        $deleted = $this->deleteDemoTokens();
        $this->line("  ลบ token demo-* ในฐานข้อมูล: $deleted ตัว");

        foreach (self::LOCAL_FILES as $path) {
            if (File::exists(base_path($path))) {
                File::delete(base_path($path));
                $this->line("  ลบไฟล์ $path");
            } else {
                $this->line("  ไม่มีไฟล์ $path (ลบแล้ว)");
            }
        }

        $leftTokens = PersonalAccessToken::where('name', 'like', 'demo-%')->count();
        $leftFiles = array_filter(self::LOCAL_FILES, fn ($p) => File::exists(base_path($p)));
        if ($leftTokens > 0 || $leftFiles !== []) {
            $this->error("ยังเหลือ: token $leftTokens ตัว, ไฟล์ ".implode(', ', $leftFiles));

            return self::FAILURE;
        }

        $this->info('เก็บกวาดครบ: ไม่มี token demo-* และไม่มีไฟล์ *.local.postman_environment.json');

        return self::SUCCESS;
    }

    private function deleteDemoTokens(): int
    {
        return PersonalAccessToken::where('name', 'like', 'demo-%')->delete();
    }

    private function invalidAction(): int
    {
        $this->error('ใช้ได้แค่ issue หรือ revoke');

        return self::FAILURE;
    }
}
