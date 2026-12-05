<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * สร้างงานสำหรับเทสต์ — definition() ใช้งานได้แล้ว: งานใหม่สถานะ todo ในโปรเจกต์ใหม่ ชื่อไม่ซ้ำ ยาวไม่เกิน 100 ตัว
 * status ไม่อยู่ใน $fillable ของ Task แต่ factory ตั้งค่าได้ เพราะ factory ไม่ผ่าน mass assignment
 * ใช้คู่กับโปรเจกต์ที่มีอยู่: Task::factory()->for($project)->create()
 *
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'title' => fake()->unique()->sentence(3),
            'status' => 'todo',
        ];
    }

    // ขั้น 8 ของ Lab: เขียน state เพิ่ม 3 ตัวที่นี่
    //   doing()                  → status = doing
    //   done()                   → status = done
    //   assignedTo(User $user)   → assignee_id = id ของผู้ใช้คนนั้น
    // รูปแบบของ state: public function ชื่อstate(): static { return $this->state([ 'คอลัมน์' => ค่า ]); }
}
