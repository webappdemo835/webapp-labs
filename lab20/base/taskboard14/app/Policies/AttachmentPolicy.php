<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Task;
use App\Models\User;

/**
 * ไฟล์แนบ: ดาวน์โหลดได้ทุกคนที่ดูงานได้, แนบได้คนที่แก้งานได้, ลบได้ admin หรือผู้อัปโหลด
 */
class AttachmentPolicy
{
    public function view(User $user, Attachment $attachment): bool
    {
        return $user->can('view', $attachment->task);
    }

    public function create(User $user, Task $task): bool
    {
        return $user->can('update', $task);
    }

    public function delete(User $user, Attachment $attachment): bool
    {
        return $user->role === 'admin' || $attachment->uploaded_by === $user->id;
    }
}
