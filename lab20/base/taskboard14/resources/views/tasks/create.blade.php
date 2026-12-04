@extends('layouts.app')

@section('title', 'เพิ่มงาน')

@section('content')
    <div class="card">
        <h1>เพิ่มงาน</h1>
        <form method="POST" action="{{ route('tasks.store') }}">
            @csrf

            <div class="form-row">
                <label for="project_id">โปรเจกต์</label>
                <select id="project_id" name="project_id" @class(['is-invalid' => $errors->has('project_id')])>
                    <option value="">-- เลือกโปรเจกต์ --</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected(old('project_id') == $project->id)>{{ $project->name }}</option>
                    @endforeach
                </select>
                @error('project_id') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="form-row">
                <label for="title">ชื่องาน</label>
                {{-- old() คืน array ได้ถ้าคำขอส่ง title[] มา: แสดงเฉพาะค่าที่เป็นข้อความ --}}
                @php($title = old('title'))
                <input type="text" id="title" name="title" value="{{ is_string($title) ? $title : '' }}" @class(['is-invalid' => $errors->has('title')])>
                @error('title') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="form-row">
                <label for="assignee_id">ผู้รับผิดชอบ</label>
                <select id="assignee_id" name="assignee_id">
                    <option value="">-- ไม่มี --</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('assignee_id') == $user->id)>{{ $user->name }} ({{ $user->role }})</option>
                    @endforeach
                </select>
                @error('assignee_id') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="form-row">
                <label for="due_date">กำหนดส่ง</label>
                @php($due = old('due_date'))
                <input type="date" id="due_date" name="due_date" value="{{ is_string($due) ? $due : '' }}">
                @error('due_date') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="actions">
                <button type="submit">บันทึก</button>
                <a class="button secondary" href="{{ route('tasks.index') }}">ยกเลิก</a>
            </div>
        </form>
    </div>
@endsection
