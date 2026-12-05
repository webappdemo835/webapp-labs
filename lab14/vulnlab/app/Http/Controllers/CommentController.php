<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** เพิ่มความเห็นใต้งาน */
class CommentController extends Controller
{
    public function store(Request $request, Task $task): RedirectResponse
    {
        $data = $request->validate(
            ['body' => ['required', 'string', 'max:2000']],
            ['body.required' => 'กรุณาพิมพ์ความเห็น', 'body.max' => 'ความเห็นยาวได้ไม่เกิน 2000 ตัวอักษร'],
        );

        $comment = $task->comments()->make($data);
        $comment->user()->associate($request->user());
        $comment->save();

        return redirect()->route('tasks.show', $task)->with('status', 'เพิ่มความเห็นแล้ว');
    }
}
