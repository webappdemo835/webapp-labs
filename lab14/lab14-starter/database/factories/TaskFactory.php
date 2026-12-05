<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * สร้างงานสำหรับเทสต์ — definition() ใช้งานได้แล้ว: งานใหม่สถานะ todo ในโปรเจกต์ใหม่ ชื่อไม่ซ้ำ ยาวไม่เกิน 100 ตัว
 * status ไม่อยู่ใน $fillable ของ Task แต่ factory ตั้งค่าได้ เพราะ factory ไม่ผ่าน mass assignment
 * ใช้คู่กับโปรเจกต์ที่มีอยู่: Task::factory()->for($project)->create()
 * state สร้างข้อมูลตั้งต้นเท่านั้น ไม่ได้พิสูจน์ว่า API ยอมให้เปลี่ยนเป็นสถานะนั้น (กฎ todo → doing → done อยู่ที่ Task::moveTo())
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

    public function doing(): static
    {
        return $this->state(['status' => 'doing']);
    }

    public function done(): static
    {
        return $this->state(['status' => 'done']);
    }

    /** ผู้รับผิดชอบงาน (member แก้ได้เฉพาะงานที่ตนรับผิดชอบ) */
    public function assignedTo(User $user): static
    {
        return $this->state(['assignee_id' => $user->id]);
    }
}
