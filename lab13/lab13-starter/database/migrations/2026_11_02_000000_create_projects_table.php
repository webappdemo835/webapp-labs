<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * โปรเจกต์: ชื่อไม่ว่าง ไม่ซ้ำ ยาวไม่เกิน 100 ตัวอักษร
     * ลบผู้ใช้ที่เป็นเจ้าของโปรเจกต์ไม่ได้ (RESTRICT) ต้องโอนโปรเจกต์ก่อน
     */
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        // Schema Builder ไม่มีคำสั่ง CHECK จึงเขียน SQL เอง: ชื่อที่ตัดช่องว่างแล้วต้องไม่ว่าง
        DB::statement("ALTER TABLE projects ADD CONSTRAINT projects_name_check CHECK (btrim(name) <> '')");
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
