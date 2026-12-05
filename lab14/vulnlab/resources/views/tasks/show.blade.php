@extends('layouts.app')

@section('title', $task->title)

@section('content')
    <div class="card">
        <h1>{{ $task->title }}</h1>
        <p>งาน #{{ $task->id }} · โปรเจกต์ {{ $task->project->name }} ·
            <span class="badge badge-{{ $task->status }}">{{ $task->status }}</span></p>
    </div>

    <div class="card">
        <h2>ความเห็น</h2>
        <ul class="comments">
            @forelse ($task->comments as $comment)
                <li>
                    <div class="muted">{{ $comment->user->name }} · {{ $comment->created_at?->format('Y-m-d H:i') }}</div>
                    <div class="comment-body">{!! $comment->body !!}</div>
                </li>
            @empty
                <li class="muted">ยังไม่มีความเห็น</li>
            @endforelse
        </ul>
        <form method="POST" action="{{ route('comments.store', $task) }}">
            @csrf
            <div class="form-row">
                <label for="body">เพิ่มความเห็น</label>
                <textarea id="body" name="body">{{ old('body') }}</textarea>
                @error('body') <div class="error">{{ $message }}</div> @enderror
            </div>
            <button type="submit">ส่งความเห็น</button>
        </form>
    </div>

    <div class="card">
        <h2>แก้ไขงาน</h2>
        <form method="POST" action="{{ route('tasks.update', $task) }}">
            @csrf
            @method('PATCH')
            <div class="form-row">
                <label for="title">ชื่องาน</label>
                <input type="text" id="title" name="title" value="{{ old('title', $task->title) }}" @class(['is-invalid' => $errors->has('title')])>
                @error('title') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="form-row">
                <label for="status">สถานะ</label>
                <select id="status" name="status">
                    @foreach (App\Models\Task::STATUSES as $status)
                        <option value="{{ $status }}" @selected(old('status', $task->status) === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                @error('status') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="actions">
                <button type="submit">บันทึก</button>
            </div>
        </form>
        <form method="POST" action="{{ route('tasks.destroy', $task) }}" class="actions">
            @csrf
            @method('DELETE')
            <button type="submit" class="danger">ลบงานนี้</button>
        </form>
    </div>
@endsection
