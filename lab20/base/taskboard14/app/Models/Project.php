<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    /** @use HasFactory<\Database\Factories\ProjectFactory> — ให้เทสต์สร้างข้อมูลด้วย Project::factory() */
    use HasFactory;

    protected $fillable = ['name', 'owner_id'];

    protected function casts(): array
    {
        return ['owner_id' => 'integer'];
    }

    /** 1 โปรเจกต์มีหลายงาน (1:N) */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** เจ้าของโปรเจกต์ — ชื่อคอลัมน์ owner_id ไม่ตรงข้อตกลง user_id จึงระบุเอง */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
