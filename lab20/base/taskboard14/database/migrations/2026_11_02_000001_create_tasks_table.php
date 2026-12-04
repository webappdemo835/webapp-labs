<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * งาน: ชื่อ 1–100 ตัวอักษร ไม่ซ้ำในโปรเจกต์เดียวกัน, สถานะ todo/doing/done
     * ลบโปรเจกต์ → งานหายตาม (CASCADE), ลบผู้ใช้ → งานยังอยู่แต่ไม่มีผู้รับผิดชอบ (SET NULL)
     */
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('title', 100);
            $table->enum('status', ['todo', 'doing', 'done'])->default('todo');
            // nullable() ต้องมาก่อน constrained() — nullOnDelete() ไม่ได้ทำให้คอลัมน์ว่างได้เอง
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'title']); // ชื่อ constraint: tasks_project_id_title_unique
        });

        DB::statement("ALTER TABLE tasks ADD CONSTRAINT tasks_title_check CHECK (btrim(title) <> '')");
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
