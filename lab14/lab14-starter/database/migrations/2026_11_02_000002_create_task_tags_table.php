<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ตารางเชื่อมงานกับแท็ก (ความสัมพันธ์ M:N) — คู่เดิมซ้ำไม่ได้ ลบงานหรือแท็กแล้วแถวหายตาม
     */
    public function up(): void
    {
        Schema::create('task_tags', function (Blueprint $table) {
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['task_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_tags');
    }
};
