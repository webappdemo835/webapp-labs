<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** ผู้ใช้สมมติของแอปจำลอง (สมชาย admin, สมหญิง member, สมศรี guest) */
class User extends Authenticatable
{
    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /** โปรเจกต์ที่เป็นสมาชิก พร้อมบทบาทในโปรเจกต์ (pivot role) */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)->withPivot('role');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
