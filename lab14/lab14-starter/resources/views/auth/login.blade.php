@extends('layouts.app')

@section('title', 'เข้าสู่ระบบ')

@section('content')
    <div class="card narrow">
        <h1>เข้าสู่ระบบ</h1>
        @error('google') <div class="error" role="alert">{{ $message }}</div> @enderror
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

        <p class="or">หรือ</p>
        <a class="button google" href="{{ route('auth.google.redirect') }}">เข้าสู่ระบบด้วย Google</a>

        {{-- การแจ้งก่อนเก็บข้อมูล (PDPA มาตรา 23) แสดง ณ จุดเก็บ ก่อนกดปุ่ม Google --}}
        <div class="notice">
            เมื่อเข้าสู่ระบบด้วย Google ระบบจัดการงานจะเก็บข้อมูล 3 อย่างจากบัญชี Google ที่คุณอนุญาต ได้แก่ รหัสบัญชี Google (sub) ชื่อ และอีเมล
            เพื่อยืนยันตัวตนและให้บริการระบบตามข้อตกลงการใช้งาน ไม่เก็บรูปโปรไฟล์และ token ของ Google
            ผู้ควบคุมข้อมูลคือทีมผู้ดูแลระบบจัดการงาน ติดต่อขอใช้สิทธิของเจ้าของข้อมูล (ขอดู แก้ไข ลบ) ได้ที่ privacy@example.com
        </div>
    </div>
@endsection
