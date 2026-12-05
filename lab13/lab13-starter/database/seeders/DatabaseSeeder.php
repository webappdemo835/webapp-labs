<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * ลำดับสำคัญ: ผู้ใช้ → โปรเจกต์ (ต้องมีเจ้าของ) → แท็ก → งาน (ต้องมีโปรเจกต์ ผู้ใช้ แท็ก)
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            ProjectSeeder::class,
            TagSeeder::class,
            TaskSeeder::class,
        ]);
    }
}
