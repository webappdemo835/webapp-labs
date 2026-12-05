<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** บันทึกส่วนตัวของโปรเจกต์ (ข้อความสมมติ) — แอปไม่มีหน้าแสดงตารางนี้ */
class PrivateNote extends Model
{
    protected $fillable = ['title', 'body'];
}
