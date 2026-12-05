@extends('layouts.app')

@section('title', 'สร้างโปรเจกต์')

@section('content')
    <div class="card">
        <h1>สร้างโปรเจกต์</h1>
        <form method="POST" action="{{ route('projects.store') }}">
            @csrf
            <div class="form-row">
                <label for="name">ชื่อโปรเจกต์</label>
                @php($name = old('name'))
                <input type="text" id="name" name="name" value="{{ is_string($name) ? $name : '' }}" @class(['is-invalid' => $errors->has('name')])>
                @error('name') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="actions">
                <button type="submit">สร้าง</button>
                <a class="button secondary" href="{{ route('tasks.index') }}">ยกเลิก</a>
            </div>
        </form>
    </div>
@endsection
