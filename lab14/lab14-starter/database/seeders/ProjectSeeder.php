<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /** เจ้าของหาจากอีเมล (ไม่ใส่ id เอง ให้ sequence ของ PostgreSQL นับต่อได้) */
    public function run(): void
    {
        $data = require __DIR__.'/data/seed_data.php';

        foreach ($data['projects'] as $project) {
            Project::create([
                'name' => $project['name'],
                'owner_id' => User::where('email', $project['owner'])->value('id'),
            ]);
        }
    }
}
