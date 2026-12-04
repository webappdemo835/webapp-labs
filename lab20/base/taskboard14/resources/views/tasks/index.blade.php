@extends('layouts.app')

@section('title', 'รายการงาน')

@section('content')
    <div class="card">
        <h2>ความคืบหน้าของโปรเจกต์</h2>
        <div class="progress">
            @foreach ($progress as $p)
                <div class="item">
                    <div>{{ $p['name'] }} <strong>{{ $p['percent'] }}%</strong></div>
                    {{-- แถบความคืบหน้าเป็น <progress> แทนการตั้งความกว้างด้วย style ในแท็ก (CSP ของแอปไม่อนุญาต style แบบ inline) --}}
                    <progress class="bar" max="100" value="{{ $p['percent'] }}">{{ $p['percent'] }}%</progress>
                </div>
            @endforeach
        </div>
    </div>

    <h1>รายการงาน</h1>

    <div class="filters">
        <a href="{{ route('tasks.index') }}" @class(['active' => $status === null])>ทั้งหมด</a>
        @foreach (['todo', 'doing', 'done'] as $s)
            <a href="{{ route('tasks.index', ['status' => $s]) }}" @class(['active' => $status === $s])>{{ $s }}</a>
        @endforeach
    </div>

    <table>
        <thead>
            <tr><th>#</th><th>ชื่องาน</th><th>โปรเจกต์</th><th>สถานะ</th><th>ผู้รับผิดชอบ</th><th>กำหนดส่ง</th></tr>
        </thead>
        <tbody>
            @forelse ($tasks as $task)
                <tr>
                    <td>{{ $task->id }}</td>
                    <td><a href="{{ route('tasks.show', $task) }}">{{ $task->title }}</a></td>
                    <td>{{ $task->project->name }}</td>
                    <td><span class="badge badge-{{ $task->status }}">{{ $task->status }}</span></td>
                    <td>{{ $task->assignee?->name ?? '-' }}</td>
                    <td>{{ $task->due_date?->format('Y-m-d') ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">ไม่มีงานในสถานะนี้</td></tr>
            @endforelse
        </tbody>
    </table>
    <p class="muted">ทั้งหมด {{ $tasks->count() }} งาน</p>
@endsection
