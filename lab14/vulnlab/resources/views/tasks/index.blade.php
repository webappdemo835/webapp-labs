@extends('layouts.app')

@section('title', 'รายการงาน')

@section('content')
    <h1>รายการงาน</h1>
    <table>
        <thead>
            <tr><th>#</th><th>ชื่องาน</th><th>โปรเจกต์</th><th>สถานะ</th></tr>
        </thead>
        <tbody>
            @forelse ($tasks as $task)
                <tr data-task-id="{{ $task->id }}">
                    <td>{{ $task->id }}</td>
                    <td><a href="{{ route('tasks.show', $task) }}">{{ $task->title }}</a></td>
                    <td>{{ $task->project->name }}</td>
                    <td><span class="badge badge-{{ $task->status }}">{{ $task->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">ยังไม่มีงาน</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
