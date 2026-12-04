<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeStatusRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Controller บาง: รับคำขอ → เรียก TaskService → ตอบ (view หรือ redirect)
 * สิทธิ์ตรวจด้วย can: บน route, ข้อมูลตรวจด้วย Form Request, กฎธุรกิจและการบันทึกอยู่ใน Service
 * (query ที่เหลือในไฟล์นี้เป็นการอ่านข้อมูลมาแสดงเท่านั้น)
 */
class TaskController extends Controller
{
    public function __construct(private TaskService $service) {}

    public function index(Request $request): View
    {
        $status = $request->validate([
            'status' => ['nullable', Rule::in(['todo', 'doing', 'done'])],
        ])['status'] ?? null;

        $tasks = Task::with(['project', 'assignee'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('id')
            ->get();

        $progress = Project::orderBy('id')->get()
            ->map(fn (Project $p) => ['name' => $p->name, 'percent' => $this->service->progressOf($p)]);

        return view('tasks.index', compact('tasks', 'status', 'progress'));
    }

    public function show(Task $task): View
    {
        $task->load(['project', 'assignee', 'tags', 'attachments.uploader']);

        return view('tasks.show', compact('task'));
    }

    public function create(): View
    {
        return view('tasks.create', $this->formOptions());
    }

    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $task = $this->service->create($request->validated());

        return redirect()->route('tasks.index')->with('status', "เพิ่มงาน \"{$task->title}\" แล้ว");
    }

    public function edit(Task $task): View
    {
        return view('tasks.edit', ['task' => $task] + $this->formOptions());
    }

    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $this->service->update($task, $request->validated());

        return redirect()->route('tasks.show', $task)->with('status', 'บันทึกการแก้ไขแล้ว');
    }

    public function changeStatus(ChangeStatusRequest $request, Task $task): RedirectResponse
    {
        $this->service->changeStatus($task, $request->validated('status'));

        return redirect()->route('tasks.show', $task)->with('status', "เปลี่ยนสถานะเป็น {$task->status} แล้ว");
    }

    public function destroy(Task $task): RedirectResponse
    {
        $title = $task->title;
        $this->service->delete($task);

        return redirect()->route('tasks.index')->with('status', "ลบงาน \"{$title}\" แล้ว");
    }

    /** ตัวเลือกของช่องโปรเจกต์และผู้รับผิดชอบในฟอร์ม */
    private function formOptions(): array
    {
        return [
            'projects' => Project::orderBy('id')->get(['id', 'name']),
            'users' => User::orderBy('id')->get(['id', 'name', 'role']),
        ];
    }
}
