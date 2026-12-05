<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/tasks');

// ยังไม่ login เท่านั้น (login แล้วเปิด /login จะถูกส่งกลับหน้างาน)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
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

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
    // id ต้องเป็น UUID (คอลัมน์ notifications.id เป็น uuid): /notifications/abc/read ได้ 404 ไม่ใช่ 500 จาก PostgreSQL
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])
        ->whereUuid('id')->name('notifications.read');
});
