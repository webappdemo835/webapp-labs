<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * เพิ่มบทบาทของผู้ใช้ (RBAC): admin / member / guest ค่าเริ่มต้น member
     * enum บน PostgreSQL = varchar(255) + CHECK ที่ยอมเฉพาะ 3 ค่านี้
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'member', 'guest'])->default('member');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
