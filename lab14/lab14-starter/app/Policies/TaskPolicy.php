<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

/**
 * สิทธิ์ต่องาน (RBAC + เจ้าของงาน) — Laravel หา Policy นี้ให้เองจากชื่อ Task → TaskPolicy
 * admin ทำได้ทุกอย่าง / member สร้างได้ แก้และเปลี่ยนสถานะเฉพาะงานที่ตัวเองรับผิดชอบ / guest ดูอย่างเดียว
 */
class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Task $task): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'member'], true);
    }

    public function update(User $user, Task $task): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'member' && $task->assignee_id === $user->id);
    }

    public function changeStatus(User $user, Task $task): bool
    {
        return $this->update($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->role === 'admin';
    }
}
