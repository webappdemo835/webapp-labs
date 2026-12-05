<?php

use App\Http\Controllers\Api\V1\TaskController;
use App\Http\Middleware\AuthenticateOnceWithBasicAuth;
use App\Http\Middleware\EnsureJsonBody;
use App\Models\Task;
use Illuminate\Support\Facades\Route;

// Laravel ใส่คำนำหน้า /api ให้ทุกเส้นทางในไฟล์นี้ และใช้กลุ่ม middleware "api" (ไม่มี session ไม่ตรวจ CSRF)
// เส้นทาง /user ที่ install:api ใส่มา (ตัวอย่างของ Sanctum ซึ่งบทนี้ไม่ใช้) ลบออกแล้ว

Route::prefix('v1')
    ->middleware([AuthenticateOnceWithBasicAuth::class,
        EnsureJsonBody::class])
    ->group(function () {
        // เส้นทาง tasks 5 เส้น ตรงกับตารางสัญญาทีละบรรทัด (ไม่มี PUT → PUT ได้ 405)
        Route::get('/tasks', [TaskController::class, 'index'])
            ->can('viewAny', Task::class);
        Route::post('/tasks', [TaskController::class, 'store'])
            ->can('create', Task::class);
        Route::get('/tasks/{task}', [TaskController::class, 'show'])
            ->name('api.v1.tasks.show')->can('view', 'task');
        Route::patch('/tasks/{task}', [TaskController::class, 'update'])
            ->can('update', 'task');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])
            ->can('delete', 'task');
    });
