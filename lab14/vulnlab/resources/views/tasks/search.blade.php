@extends('layouts.app')

@section('title', 'ค้นหางาน')

@section('content')
    <h1>ค้นหางาน</h1>
    <form method="GET" action="{{ route('tasks.search') }}" class="card">
        <div class="form-row">
            <label for="q">ชื่องานมีคำว่า</label>
            <input type="text" id="q" name="q" value="{{ $q }}">
        </div>
        <button type="submit">ค้นหา</button>
    </form>

    @if ($sqlError !== null)
        <div class="sql-error" role="alert">คำค้นนี้ทำให้ฐานข้อมูลตอบ error: {{ $sqlError }}</div>
    @elseif ($q !== '')
        <p class="muted">ผลการค้นหา "{{ $q }}": {{ count($rows) }} รายการ</p>
        <table>
            <thead>
                <tr><th>#</th><th>ชื่องาน</th><th>สถานะ</th></tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr data-task-id="{{ $row->id }}">
                        <td>{{ $row->id }}</td>
                        <td><a href="{{ route('tasks.show', $row->id) }}">{{ $row->title }}</a></td>
                        <td>{{ $row->status }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
