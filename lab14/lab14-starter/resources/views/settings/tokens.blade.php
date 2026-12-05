@extends('layouts.app')

@section('title', 'API Token ของฉัน')

@section('content')
    <div class="card">
        <h1>API Token ของฉัน</h1>
        <p class="muted">ใช้เรียก <code>/api/v1</code> ด้วย header <code>Authorization: Bearer &lt;token&gt;</code> — สิทธิ์จริง = ability ของ token ร่วมกับบทบาทของบัญชี</p>

        @if (session('plainTextToken'))
            <div class="flash flash-ok token-once" role="status">
                <p>token ใหม่ (แสดงครั้งเดียว):</p>
                <code class="token-value">{{ session('plainTextToken') }}</code>
            </div>
        @endif

        <form method="POST" action="{{ route('settings.tokens.store') }}">
            @csrf
            <div class="form-row">
                <label for="name">ชื่อ token</label>
                <input type="text" id="name" name="name" maxlength="50" value="{{ old('name') }}" @class(['is-invalid' => $errors->has('name')])>
                @error('name') <div class="error">{{ $message }}</div> @enderror
            </div>

            <fieldset class="form-row">
                <legend>สิทธิ์ (ability)</legend>
                @foreach ($abilities as $ability)
                    <label><input type="checkbox" name="abilities[]" value="{{ $ability }}" @checked(in_array($ability, (array) old('abilities', ['tasks:read']), true))> {{ $ability }}</label>
                @endforeach
                @error('abilities') <div class="error">{{ $message }}</div> @enderror
                @error('abilities.*') <div class="error">{{ $message }}</div> @enderror
            </fieldset>

            <div class="form-row">
                <label for="expires_in_days">อายุ</label>
                <select id="expires_in_days" name="expires_in_days">
                    @foreach ($expiryDays as $days)
                        <option value="{{ $days }}" @selected((int) old('expires_in_days', 7) === $days)>{{ $days }} วัน</option>
                    @endforeach
                </select>
                @error('expires_in_days') <div class="error">{{ $message }}</div> @enderror
            </div>

            <button type="submit">สร้าง token</button>
        </form>
    </div>

    <div class="card">
        <h2>token ที่ใช้งานอยู่</h2>
        @if ($tokens->isEmpty())
            <p class="muted">ยังไม่มี token</p>
        @else
            <table>
                <thead>
                    <tr><th>ชื่อ</th><th>ability</th><th>ใช้ล่าสุด</th><th>หมดอายุ</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($tokens as $token)
                        <tr>
                            <td>{{ $token->name }}</td>
                            <td>{{ implode(', ', $token->abilities) }}</td>
                            <td>{{ $token->last_used_at?->format('Y-m-d H:i') ?? 'ยังไม่เคยใช้' }}</td>
                            <td>{{ $token->expires_at?->format('Y-m-d H:i') ?? 'ไม่หมดอายุ' }}</td>
                            <td>
                                <form class="inline" method="POST" action="{{ route('settings.tokens.destroy', $token->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="secondary">เพิกถอน</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
