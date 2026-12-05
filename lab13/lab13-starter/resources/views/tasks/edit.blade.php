@extends('layouts.app')

@section('title', 'แก้ไขงาน')

@section('content')
    <div class="card">
        <h1>แก้ไขงาน</h1>
        <p class="muted">โปรเจกต์: {{ $task->project->name }} · สถานะ: {{ $task->status }} (เปลี่ยนสถานะได้ที่หน้ารายละเอียดงาน)</p>
        <form method="POST" action="{{ route('tasks.update', $task) }}">
            @csrf
            @method('PATCH')

            <div class="form-row">
                <label for="title">ชื่องาน</label>
                {{-- old() คืน array ได้ถ้าคำขอส่ง title[] มา: ไม่ใช่ข้อความ → ใช้ค่าเดิมของงาน --}}
                @php($title = old('title', $task->title))
                <input type="text" id="title" name="title" value="{{ is_string($title) ? $title : $task->title }}" @class(['is-invalid' => $errors->has('title')])>
                @error('title') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="form-row">
                <label for="assignee_id">ผู้รับผิดชอบ</label>
                <select id="assignee_id" name="assignee_id">
                    <option value="">-- ไม่มี --</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('assignee_id', $task->assignee_id) == $user->id)>{{ $user->name }} ({{ $user->role }})</option>
                    @endforeach
                </select>
                @error('assignee_id') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="form-row">
                <label for="due_date">กำหนดส่ง</label>
                @php($due = old('due_date', $task->due_date?->format('Y-m-d')))
                <input type="date" id="due_date" name="due_date" value="{{ is_string($due) ? $due : $task->due_date?->format('Y-m-d') }}">
                @error('due_date') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="actions">
                <button type="submit">บันทึกการแก้ไข</button>
                <a class="button secondary" href="{{ route('tasks.show', $task) }}">ยกเลิก</a>
            </div>
        </form>
    </div>
@endsection
