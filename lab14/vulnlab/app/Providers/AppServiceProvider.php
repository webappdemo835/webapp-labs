<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // {task} ใน URL ต้องเป็นเลข 1–18 หลักที่ไม่ขึ้นต้นด้วย 0: /tasks/abc ได้ 404 และ /tasks/search ไม่ชนกับ /tasks/{task}
        Route::pattern('task', '[1-9][0-9]{0,17}');
    }
}
