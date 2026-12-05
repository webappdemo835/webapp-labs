<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Support\SafeSqlError;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** หน้างาน: รายการ ค้นหา รายละเอียด แก้ ลบ */
class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $tasks = Task::with('project')->orderBy('id')->get();

        return view('tasks.index', ['tasks' => $tasks]);
    }

    public function search(Request $request): View
    {
        $q = $request->query('q');
        $q = is_string($q) ? trim($q) : '';
        $rows = [];
        $sqlError = null;

        if ($q !== '') {
            try {
                $rows = DB::select("SELECT id, title, status FROM tasks WHERE title ILIKE '%{$q}%' ORDER BY id");
            } catch (QueryException $e) {
                $sqlError = SafeSqlError::describe($e);
            }
        }

        return view('tasks.search', ['q' => $q, 'rows' => $rows, 'sqlError' => $sqlError]);
    }

    public function show(Task $task): View
    {
        $task->load(['project', 'comments.user']);

        return view('tasks.show', ['task' => $task]);
    }

    public function update(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        $data = $request->validate(
            ['title' => ['required', 'string', 'max:100'], 'status' => ['required', Rule::in(Task::STATUSES)]],
            ['title.required' => 'กรุณากรอกชื่องาน', 'title.max' => 'ชื่องานยาวได้ไม่เกิน 100 ตัวอักษร', 'status.in' => 'สถานะต้องเป็น todo, doing หรือ done'],
        );
        $task->update($data);

        // ฟอร์มในเบราว์เซอร์ → กลับหน้ารายละเอียด (302) | คำขอแบบ JSON (เช่นในเทสต์) → 200 พร้อมข้อมูลงาน
        return $request->expectsJson()
            ? response()->json(['id' => $task->id, 'title' => $task->title, 'status' => $task->status])
            : redirect()->route('tasks.show', $task)->with('status', 'บันทึกการแก้ไขแล้ว');
    }

    public function destroy(Request $request, Task $task): Response|RedirectResponse
    {
        $task->delete();

        // ฟอร์มในเบราว์เซอร์ → กลับหน้ารายการ (302) | คำขอแบบ JSON → 204 No Content
        return $request->expectsJson()
            ? response()->noContent()
            : redirect()->route('tasks.index')->with('status', 'ลบงานแล้ว');
    }
}
