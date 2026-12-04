<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ล็อกอินด้วย Google: เก็บ sub ของ Google ใน google_id (ตัวระบุหลักของบัญชี Google — อีเมลเปลี่ยนได้ แต่ sub ไม่ถูกนำไปใช้ซ้ำ)
     * google_id ว่างได้ (บัญชีรหัสผ่านเดิม) และห้ามซ้ำ (ฐานข้อมูลปฏิเสธแถวที่สองด้วย SQLSTATE 23505)
     * password ว่างได้: ผู้ใช้ที่สร้างจาก Google ไม่มีรหัสผ่านในระบบเรา (Auth::attempt กับผู้ใช้นี้คืน false ไม่ error)
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id')->nullable()->unique();
            $table->string('password')->nullable()->change();
        });
    }

    /**
     * ย้อนกลับ: ต้องจัดการผู้ใช้ที่ password เป็น null ก่อน (ลบหรือตั้งรหัสผ่าน)
     * ไม่เช่นนั้น PostgreSQL ปฏิเสธ NOT NULL ด้วย SQLSTATE 23502 และ rollback ล้ม
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable(false)->change();
            $table->dropUnique(['google_id']);
            $table->dropColumn('google_id');
        });
    }
};
