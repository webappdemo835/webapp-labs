<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    /** งาน 10 งาน + แท็กของแต่ละงาน (แถวใน task_tags) */
    public function run(): void
    {
        $data = require __DIR__.'/data/seed_data.php';

        foreach ($data['tasks'] as $row) {
            $task = Task::create([
                'project_id' => Project::where('name', $row['project'])->value('id'),
                'title' => $row['title'],
                'status' => $row['status'], // ใส่ได้เพราะ seeder รันแบบ unguarded
                'assignee_id' => $row['assignee'] ? User::where('email', $row['assignee'])->value('id') : null,
                'due_date' => $row['due_date'],
            ]);

            $task->tags()->attach(Tag::whereIn('name', $row['tags'])->pluck('id'));
        }
    }
}
