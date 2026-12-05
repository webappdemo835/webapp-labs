<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{
    /** สร้างจากค่าที่ Controller ประกอบเองเท่านั้น (ไม่รับ input ของผู้ใช้ตรง ๆ) */
    protected $fillable = [
        'task_id', 'uploaded_by', 'disk', 'path', 'thumbnail_path',
        'thumbnail_status', 'original_name', 'mime_type', 'size',
    ];

    protected function casts(): array
    {
        return [
            'task_id' => 'integer',
            'uploaded_by' => 'integer',
            'size' => 'integer',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    /** path ทั้งหมดบนดิสก์ของแถวนี้ (ต้นฉบับ + ภาพย่อถ้ามี) */
    public function storedPaths(): array
    {
        return array_values(array_filter([$this->path, $this->thumbnail_path]));
    }
}
