<?php

use App\Http\Controllers\Api\V1\TaskController;
use App\Http\Middleware\EnsureJsonBody;
use App\Models\Task;
use Illuminate\Support\Facades\Route;

// Laravel ใส่คำนำหน้า /api ให้ทุกเส้นทางในไฟล์นี้ และใช้กลุ่ม middleware "api" (ไม่มี session ไม่ตรวจ CSRF)
// ยืนยันตัวตนด้วย Sanctum Bearer token (2.0.0 — เดิม HTTP Basic) ลำดับที่ทำงานจริง:
// auth:sanctum (401) → throttle:api ต่อผู้ใช้ (429) → หา Model (404) → ตรวจเนื้อหา JSON (400/415) → abilities (403) → Policy ด้วย can: (403)
// (Laravel เรียง Authenticate ก่อน ThrottleRequests เองตาม $middlewarePriority ไม่ว่าเขียนลำดับในรายการอย่างไร)

Route::prefix('v1')
    ->middleware(['auth:sanctum', 'throttle:api', EnsureJsonBody::class])
    ->group(function () {
        // เส้นทาง tasks 5 เส้น ตรงกับตารางสัญญาทีละบรรทัด (ไม่มี PUT → PUT ได้ 405)
        // abilities = ขอบเขตของ token (ชั้นที่ 1) · can = Policy ตามบทบาทของผู้ใช้ (ชั้นที่ 2) — ต้องผ่านทั้งสองชั้น
        Route::get('/tasks', [TaskController::class, 'index'])
            ->middleware('abilities:tasks:read')->can('viewAny', Task::class);
        Route::post('/tasks', [TaskController::class, 'store'])
            ->middleware('abilities:tasks:write')->can('create', Task::class);
        Route::get('/tasks/{task}', [TaskController::class, 'show'])
            ->name('api.v1.tasks.show')->middleware('abilities:tasks:read')->can('view', 'task');
        Route::patch('/tasks/{task}', [TaskController::class, 'update'])
            ->middleware('abilities:tasks:write')->can('update', 'task');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])
            ->middleware('abilities:tasks:write')->can('delete', 'task');
    });

Route::prefix('v1/auth')
    ->withoutMiddleware(\Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class)
    ->group(function () {
        Route::middleware([
            \App\Http\Middleware\RequireStatefulOrigin::class,
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
        ])->group(function () {
            Route::post('/login', [\App\Http\Controllers\Api\V1\SpaAuthController::class, 'login'])->middleware('throttle:login');
            Route::post('/logout', [\App\Http\Controllers\Api\V1\SpaAuthController::class, 'logout']);
        });
    });
Route::get('v1/auth/me', [\App\Http\Controllers\Api\V1\SpaAuthController::class, 'me'])->middleware('auth:sanctum');

// ===== บทที่ 17: ส่วนเชื่อม AI (แพตช์ laravel-ai-patch) =====
// ลำดับ: auth:sanctum (401) → throttle:api (429 ของเราเอง ส่งตรง ไม่ใช่ 503) → ตรวจเนื้อหา JSON (400/415) → abilities (403) → Policy create (guest = 403)
// ตรวจ input (422) และเรียก ai-service อยู่ใน controller ตามลำดับนั้น
Route::post('v1/ai/suggestions', \App\Http\Controllers\Api\V1\AiSuggestionController::class)
    ->middleware(['auth:sanctum', 'throttle:api', EnsureJsonBody::class, 'abilities:tasks:write'])
    ->can('create', Task::class);
