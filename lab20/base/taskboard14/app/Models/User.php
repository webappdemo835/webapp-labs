<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * ช่องที่รับจาก create()/update() แบบ mass assignment ได้
     * role ไม่อยู่ในรายการนี้ — ส่ง role=admin มากับฟอร์มก็ตั้งบทบาทเองไม่ได้
     */
    protected $fillable = ['name', 'email', 'password'];

    /** ช่องที่ไม่แสดงเมื่อแปลงเป็น array/JSON */
    protected $hidden = ['password', 'remember_token', 'google_id'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed', // ตั้งค่า password เมื่อไร Laravel hash ด้วย bcrypt ให้เอง
        ];
    }

    /** งานที่ผู้ใช้คนนี้รับผิดชอบ (tasks.assignee_id) */
    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assignee_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
