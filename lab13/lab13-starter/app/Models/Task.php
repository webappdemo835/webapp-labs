<?php

namespace App\Models;

use App\Exceptions\InvalidStatusTransition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    /** @use HasFactory<\Database\Factories\TaskFactory> — ให้เทสต์สร้างข้อมูลด้วย Task::factory() */
    use HasFactory;

    /** สถานะถัดไปที่อนุญาต: todo → doing → done ทีละขั้น */
    public const NEXT_STATUS = ['todo' => 'doing', 'doing' => 'done'];

    /**
     * status ไม่อยู่ใน $fillable — create()/update() ตั้งสถานะไม่ได้
     * ทางที่ถูกในการเปลี่ยนสถานะคือ moveTo() (ทางตรงอย่าง forceFill()/update() ข้ามกฎได้ ห้ามใช้)
     */
    protected $fillable = ['project_id', 'title', 'assignee_id', 'due_date'];

    /** ค่าเริ่มต้นของงานใหม่ (ตรงกับ DEFAULT ของคอลัมน์) */
    protected $attributes = ['status' => 'todo'];

    protected function casts(): array
    {
        return [
            'project_id' => 'integer',
            'assignee_id' => 'integer',
            'due_date' => 'date',
            'due_reminded_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** ผู้รับผิดชอบ — Laravel เดาคอลัมน์จากชื่อเมธอดได้เอง (assignee → assignee_id) ที่ระบุไว้เพื่อให้อ่านง่าย */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /** ตาราง pivot ชื่อ task_tags ไม่ตรงข้อตกลง tag_task จึงระบุเอง */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'task_tags');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    /**
     * เปลี่ยนสถานะตามกฎ todo → doing → done (เปลี่ยนในหน่วยความจำ ยังไม่บันทึก)
     *
     * @throws InvalidStatusTransition เมื่อข้ามขั้น ถอยหลัง หรือเปลี่ยนเป็นค่าเดิม
     */
    public function moveTo(string $to): void
    {
        if ((self::NEXT_STATUS[$this->status] ?? null) !== $to) {
            throw new InvalidStatusTransition($this->status, $to);
        }

        $this->status = $to;
    }
}
