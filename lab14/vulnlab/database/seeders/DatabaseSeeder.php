<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * ข้อมูลตั้งต้นตายตัวของแอปจำลอง (ข้อมูลสมมติทั้งหมด) — id คงที่ทุกครั้ง ชุดทดสอบอ้าง id เหล่านี้
 *   ผู้ใช้ 3 คน · โปรเจกต์ 2 โครงการ · งาน id 1–5 · ความเห็น · บันทึกส่วนตัว (private_notes) id 1–2
 * ใส่ id เองแล้วตั้ง sequence ต่อจาก id สูงสุด → แถวที่เพิ่มทีหลังได้ id ถัดไปโดยไม่ชนกัน
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $password = Hash::make('taskboard-demo-2026'); // รหัสสาธิตของห้องเรียน

        DB::table('users')->insert([
            ['id' => 1, 'name' => 'สมชาย', 'email' => 'somchai@example.com', 'role' => 'admin', 'password' => $password, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'สมหญิง', 'email' => 'somying@example.com', 'role' => 'member', 'password' => $password, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'name' => 'สมศรี', 'email' => 'somsri@example.com', 'role' => 'guest', 'password' => $password, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('projects')->insert([
            ['id' => 1, 'name' => 'ทีมสมชาย', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'โครงการลับของสมชาย', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // สมาชิกและบทบาทในโปรเจกต์: โปรเจกต์ 1 มีทั้งสามคน, โปรเจกต์ 2 มีสมชายคนเดียว
        DB::table('project_user')->insert([
            ['project_id' => 1, 'user_id' => 1, 'role' => 'admin'],
            ['project_id' => 1, 'user_id' => 2, 'role' => 'member'],
            ['project_id' => 1, 'user_id' => 3, 'role' => 'guest'],
            ['project_id' => 2, 'user_id' => 1, 'role' => 'admin'],
        ]);

        DB::table('tasks')->insert([
            ['id' => 1, 'project_id' => 1, 'title' => 'ออกแบบหน้าเข้าสู่ระบบ', 'status' => 'doing', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'project_id' => 1, 'title' => 'แผนทดสอบ', 'status' => 'todo', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'project_id' => 1, 'title' => "รายงานของ O'Brien", 'status' => 'todo', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'project_id' => 2, 'title' => 'แผนงบประมาณ', 'status' => 'doing', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'project_id' => 2, 'title' => 'สรุปรายชื่อผู้สนับสนุน', 'status' => 'todo', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('comments')->insert([
            ['id' => 1, 'task_id' => 1, 'user_id' => 2, 'body' => 'ร่างหน้าจอเสร็จแล้ว รอตรวจ', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'task_id' => 2, 'user_id' => 1, 'body' => 'เพิ่มกรณีทดสอบรหัสผ่านผิดด้วย', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'task_id' => 4, 'user_id' => 1, 'body' => 'ตัวเลขยังเป็นความลับ อย่าเพิ่งแชร์', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // บันทึกส่วนตัวของโปรเจกต์ 2 (ข้อความสมมติ) — แอปไม่มีหน้าแสดงตารางนี้
        DB::table('private_notes')->insert([
            ['id' => 1, 'project_id' => 2, 'title' => 'เพดานงบโครงการลับ (สมมติ)', 'body' => 'งบสมมติ 120,000 บาท ใช้ฝึกเท่านั้น', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'project_id' => 2, 'title' => 'ผู้สนับสนุนที่ยังไม่ประกาศ (สมมติ)', 'body' => 'บริษัทสมมติ ก. และ ข. ใช้ฝึกเท่านั้น', 'created_at' => $now, 'updated_at' => $now],
        ]);

        foreach (['users', 'projects', 'tasks', 'comments', 'private_notes'] as $table) {
            DB::statement("SELECT setval(pg_get_serial_sequence('$table', 'id'), (SELECT MAX(id) FROM $table))");
        }
    }
}
