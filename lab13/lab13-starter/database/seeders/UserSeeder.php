<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * ผู้ใช้ 5 คน รหัสผ่านสาธิตเดียวกัน (cast 'hashed' ของ User hash ด้วย bcrypt ให้เอง)
     * db:seed รันแบบ unguarded จึงใส่ role ได้แม้ role ไม่อยู่ใน $fillable
     */
    public function run(): void
    {
        $data = require __DIR__.'/data/seed_data.php';

        foreach ($data['users'] as $user) {
            User::create($user + ['password' => $data['demo_password']]);
        }
    }
}
