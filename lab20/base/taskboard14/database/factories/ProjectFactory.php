<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * สร้างโปรเจกต์สำหรับเทสต์: ชื่อไม่ซ้ำ + เจ้าของใหม่จาก UserFactory (ใช้งานได้ทันที ไม่ต้องแก้)
 *
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'owner_id' => User::factory(),
        ];
    }
}
