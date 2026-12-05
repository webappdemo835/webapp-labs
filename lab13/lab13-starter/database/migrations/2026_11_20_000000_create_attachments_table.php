<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ไฟล์แนบของงาน: เก็บ disk + path ทุกแถว เพื่อให้อ่าน/ลบ/ทำภาพย่อจากดิสก์ที่บันทึกไว้ของแถวนั้นเสมอ
     * thumbnail_status: none (PDF ไม่มีภาพย่อ) / pending (รอคิว) / ready / failed
     */
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('disk', 20);
            $table->string('path');
            $table->string('thumbnail_path')->nullable();
            $table->enum('thumbnail_status', ['none', 'pending', 'ready', 'failed'])->default('none');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
