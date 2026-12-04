<?php

namespace App\Providers;

use App\Notifications\LaravelNotifier;
use App\Notifications\Notifier;
use App\Repositories\EloquentTaskRepository;
use App\Repositories\TaskRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * ผูก interface กับคลาสจริงใน Service Container
     * ใครขอ TaskRepository/Notifier ทาง constructor (เช่น TaskService) ได้คลาสเหล่านี้
     */
    public function register(): void
    {
        $this->app->bind(TaskRepository::class, EloquentTaskRepository::class);
        $this->app->bind(Notifier::class, LaravelNotifier::class);
    }

    public function boot(): void
    {
        // {task} และ {attachment} ใน URL ต้องเป็นเลข 1–18 หลักที่ไม่ขึ้นต้นด้วย 0: /tasks/abc ได้ 404
        // ไม่ส่งค่าไปถึงฐานข้อมูล และไม่เกินช่วงของ bigint (สูงสุด 9223372036854775807 = 19 หลัก)
        Route::pattern('task', '[1-9][0-9]{0,17}');
        Route::pattern('attachment', '[1-9][0-9]{0,17}');

        // ชื่องานที่ผู้ใช้ตั้งไปอยู่ในอีเมล (Markdown): {{ }} กัน HTML แต่ไม่กันลิงก์/รูปแบบ Markdown → escape ให้เป็นข้อความธรรมดา
        Markdown::withSecuredEncoding();

        $this->configureRateLimiting();
    }

    /**
     * limiter แยกตามจุดประสงค์ (ตัวเลขจาก config/security.php ← .env) — เกินโควตาได้ 429 + Retry-After
     * ตัวนับเก็บใน cache store ที่ตั้งใน .env (CACHE_STORE) คีย์ = ชื่อ limiter + ผู้ใช้/IP
     */
    private function configureRateLimiting(): void
    {
        // ip: global middleware (ก่อนตรวจ token) นับเฉพาะ api/* — คำขอที่ไม่มี token/ token ผิดก็ถูกนับ
        RateLimiter::for('ip', function (Request $request) {
            return $request->is('api/*')
                ? Limit::perMinute(config('security.rate_limits.ip_per_minute'))->by($request->ip())
                : Limit::none(); // หน้าเว็บ /api-docs และ asset ไม่นับ
        });

        // api: ต่อผู้ใช้ หลัง auth:sanctum (คนละคนจาก IP เดียวกันมีโควตาของตัวเอง)
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(config('security.rate_limits.api_per_minute'))
                ->by($request->user()?->id ?: $request->ip());
        });

        // login: ต่ออีเมล+IP (เดารหัสของบัญชีเดียว) และต่อ IP อย่างเดียว (ไล่หลายบัญชี)
        RateLimiter::for('login', function (Request $request) {
            $email = mb_strtolower((string) $request->input('email'));

            return [
                Limit::perMinute(config('security.rate_limits.login_per_minute'))->by($email.'|'.$request->ip()),
                Limit::perMinute(config('security.rate_limits.login_ip_per_minute'))->by($request->ip()),
            ];
        });

        // tokens: การออก API token ต่อผู้ใช้
        RateLimiter::for('tokens', function (Request $request) {
            return Limit::perHour(config('security.rate_limits.tokens_per_hour'))
                ->by($request->user()?->id ?: $request->ip());
        });
    }
}
