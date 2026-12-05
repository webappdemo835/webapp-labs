@extends('layouts.app')

@section('title', 'เข้าสู่ระบบ')

@section('content')
    <div class="card" style="max-width: 560px">
        <h1>เข้าสู่ระบบ</h1>
        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="form-row">
                <label for="email">อีเมล</label>
                @php($email = old('email'))
                <input type="email" id="email" name="email" value="{{ is_string($email) ? $email : '' }}" autofocus @class(['is-invalid' => $errors->has('email')])>
                @error('email') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="form-row">
                <label for="password">รหัสผ่าน</label>
                <input type="password" id="password" name="password">
                @error('password') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="form-row">
                <label><input type="checkbox" name="remember" value="1"> จำฉันไว้</label>
            </div>

            <button type="submit">เข้าสู่ระบบ</button>
        </form>
    </div>
@endsection
