<?php

namespace App\Providers;

use App\Notifications\LaravelNotifier;
use App\Notifications\Notifier;
use App\Repositories\EloquentTaskRepository;
use App\Repositories\TaskRepository;
use Illuminate\Mail\Markdown;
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
    }
}
