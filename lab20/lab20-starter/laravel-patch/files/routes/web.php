<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\GoogleLoginController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\Settings\ApiTokenController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/tasks');

// เอกสาร API (Swagger UI): Laravel ส่ง HTML เองเพื่อให้ผ่าน middleware ของ header ความปลอดภัย
// (ไฟล์ static ใต้ public/ ที่ php artisan serve ส่งตรงไม่ผ่าน middleware) — asset ยังอยู่ใต้ public/docs/
Route::get('/api-docs', fn () => response(file_get_contents(resource_path('api-docs/index.html')))->header('Content-Type', 'text/html; charset=UTF-8'))
    ->middleware(\App\Http\Middleware\ApiDocsContentSecurityPolicy::class)
    ->name('api-docs');
Route::permanentRedirect('/docs/index.html', '/api-docs');

// ยังไม่ login เท่านั้น (login แล้วเปิด /login จะถูกส่งกลับหน้างาน)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');

    // ล็อกอินด้วย Google (Socialite): redirect ไปหน้า consent → Google ส่งกลับที่ callback
    Route::get('/auth/google/redirect', [GoogleLoginController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleLoginController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // สิทธิ์ทุก action ตรวจด้วย Policy ก่อนถึง Form Request และ Controller (ไม่ผ่าน = 403)
    Route::resource('tasks', TaskController::class)
        ->middlewareFor('index', 'can:viewAny,App\Models\Task')
        ->middlewareFor(['create', 'store'], 'can:create,App\Models\Task')
        ->middlewareFor('show', 'can:view,task')
        ->middlewareFor(['edit', 'update'], 'can:update,task')
        ->middlewareFor('destroy', 'can:delete,task');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'changeStatus'])
        ->name('tasks.status')->middleware('can:changeStatus,task');

    Route::get('/projects/create', [ProjectController::class, 'create'])
        ->name('projects.create')->middleware('can:create,App\Models\Project');
    Route::post('/projects', [ProjectController::class, 'store'])
        ->name('projects.store')->middleware('can:create,App\Models\Project');

    Route::post('/tasks/{task}/attachments', [AttachmentController::class, 'store'])
        ->name('attachments.store')->middleware('can:create,App\Models\Attachment,task');
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'download'])
        ->name('attachments.download')->middleware('can:view,attachment');
    Route::get('/attachments/{attachment}/thumbnail', [AttachmentController::class, 'thumbnail'])
        ->name('attachments.thumbnail')->middleware('can:view,attachment');
    Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])
        ->name('attachments.destroy')->middleware('can:delete,attachment');

    // หน้า "API Token ของฉัน": ออก/ดู/เพิกถอน token ของตัวเอง (token ของคนอื่นได้ 404)
    Route::get('/settings/tokens', [ApiTokenController::class, 'index'])->name('settings.tokens.index');
    Route::post('/settings/tokens', [ApiTokenController::class, 'store'])->name('settings.tokens.store')->middleware('throttle:tokens');
    Route::delete('/settings/tokens/{token}', [ApiTokenController::class, 'destroy'])->whereNumber('token')->name('settings.tokens.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
    // id ต้องเป็น UUID (คอลัมน์ notifications.id เป็น uuid): /notifications/abc/read ได้ 404 ไม่ใช่ 500 จาก PostgreSQL
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])
        ->whereUuid('id')->name('notifications.read');
});

// Lab 20 [สาธิต]: SSE ตัวอย่าง — ส่ง tick 5 ครั้งห่างกัน 1 วินาทีแล้วจบ (สตรีมจำกัด; ไม่มีข้อมูลผู้ใช้)
// ปิดสตรีมฝั่งไคลเอนต์ด้วย EventSource.close() เมื่อได้เหตุการณ์ `update` ที่มีข้อมูล </stream>
Route::get('/ch20/sse', function () {
    return response()->eventStream(function () {
        for ($i = 1; $i <= 5; $i++) {
            yield new \Illuminate\Http\StreamedEvent(event: 'tick', data: ['n' => $i, 'at' => now()->format('H:i:s')]);
            sleep(1);
        }
    });
});
