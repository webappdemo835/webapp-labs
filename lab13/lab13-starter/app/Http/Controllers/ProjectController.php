<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * สร้างโปรเจกต์ (สิทธิ์ admin ตรวจด้วย can:create,App\Models\Project บน route)
 */
class ProjectController extends Controller
{
    public function create(): View
    {
        return view('projects.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['name' => ['required', 'string', 'max:100', 'unique:projects,name']],
            [
                'name.required' => 'ชื่อโปรเจกต์ต้องไม่ว่าง',
                'name.max' => 'ชื่อโปรเจกต์ยาวเกิน 100 ตัวอักษร',
                'name.unique' => 'มีโปรเจกต์ชื่อนี้แล้ว',
            ],
        );

        $project = Project::create(['name' => $data['name'], 'owner_id' => $request->user()->id]);

        return redirect()->route('tasks.index')->with('status', "สร้างโปรเจกต์ \"{$project->name}\" แล้ว");
    }
}
