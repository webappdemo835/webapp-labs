<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * เวลาที่จองการส่งเตือน "ครบกำหนดพรุ่งนี้" ของงาน (null = ยังไม่ได้เตือน)
     * ไฟล์ใหม่แทนการแก้ไฟล์สร้างตาราง tasks ที่รันบนเครื่องอื่นไปแล้ว
     */
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->timestampTz('due_reminded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('due_reminded_at');
        });
    }
};
