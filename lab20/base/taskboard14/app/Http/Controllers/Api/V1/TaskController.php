<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PatchTaskRequest;
use App\Http\Requests\Api\V1\StoreTaskApiRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * API ของงาน /api/v1/tasks — Controller บาง: รับคำขอ → Form Request → TaskService → Resource
 * กฎธุรกิจทั้งหมดอยู่ใน TaskService ตัวเดียวกับหน้าเว็บ (ไม่ครอบด้วย DB::transaction)
 * สิทธิ์ตรวจด้วย ->can(...) บน route ก่อนถึง action
 */
class TaskController extends Controller
{
    public function __construct(private TaskService $tasks) {}

    /** GET /api/v1/tasks?status=&page=&per_page= */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = $request->validate([
            'status' => ['sometimes', Rule::in(['todo', 'doing', 'done'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ], [
            'status.in' => 'สถานะต้องเป็น todo, doing หรือ done',
            'page.*' => 'page ต้องเป็นจำนวนเต็มตั้งแต่ 1',
            'per_page.*' => 'per_page ต้องเป็นจำนวนเต็ม 1–50',
        ]);

        $tasks = Task::query()
            ->when($query['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->orderBy('id')
            ->paginate((int) ($query['per_page'] ?? 10))
            ->withQueryString(); // ลิงก์หน้าถัดไปคง ?status= และ per_page= ไว้

        return TaskResource::collection($tasks);
    }

    /** POST /api/v1/tasks → 201 + Location */
    public function store(StoreTaskApiRequest $request): JsonResponse
    {
        $task = $this->tasks->create($request->validated());

        return (new TaskResource($task))
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.v1.tasks.show', $task));
    }

    /** GET /api/v1/tasks/{id} — ไม่พบ = 404 จาก route model binding */
    public function show(Task $task): TaskResource
    {
        return new TaskResource($task);
    }

    /** PATCH /api/v1/tasks/{id} — status ข้ามขั้น = 409 และไม่บันทึกฟิลด์อื่น */
    public function update(PatchTaskRequest $request, Task $task): TaskResource
    {
        $data = $request->validated();
        if (array_key_exists('status', $data)) {
            Gate::authorize('changeStatus', $task);
        }

        return new TaskResource($this->tasks->update($task, $data));
    }

    /** DELETE /api/v1/tasks/{id} → 204 ไม่มีเนื้อหา */
    public function destroy(Task $task): Response
    {
        $this->tasks->delete($task);

        return response()->noContent();
    }
}
