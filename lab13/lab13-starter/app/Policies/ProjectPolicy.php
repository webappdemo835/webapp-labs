<?php

namespace App\Policies;

use App\Models\User;

/**
 * สร้างโปรเจกต์ได้เฉพาะ admin (แทน middleware role:admin ของ Lab)
 */
class ProjectPolicy
{
    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }
}
