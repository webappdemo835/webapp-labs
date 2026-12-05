<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * บันทึกส่วนตัวของโปรเจกต์ (ข้อความสมมติ) — ไม่มีหน้าไหนของแอปแสดงตารางนี้
     * ใช้พิสูจน์ผลของ SQL Injection: ถ้าเห็นข้อความในตารางนี้ในหน้าค้นหา แปลว่าอ่านข้อมูลที่ไม่ควรเห็นได้
     */
    public function up(): void
    {
        Schema::create('private_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('title', 100);
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('private_notes');
    }
};
