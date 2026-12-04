@extends('layouts.app')

@section('title', 'แจ้งเตือน')

@section('content')
    <h1>แจ้งเตือน</h1>

    @if (auth()->user()->unreadNotifications()->exists())
        <form method="POST" action="{{ route('notifications.readAll') }}" class="actions">
            @csrf
            @method('PATCH')
            <button type="submit" class="secondary">อ่านทั้งหมดแล้ว</button>
        </form>
    @endif

    <table>
        <thead><tr><th>เวลา</th><th>ข้อความ</th><th>สถานะ</th></tr></thead>
        <tbody>
            @forelse ($notifications as $n)
                <tr @class(['unread' => $n->read_at === null])>
                    <td>{{ $n->created_at->timezone('Asia/Bangkok')->format('Y-m-d H:i') }}</td>
                    <td>{{ $n->data['message'] ?? '' }}</td>
                    <td>
                        @if ($n->read_at === null)
                            <form class="inline" method="POST" action="{{ route('notifications.read', $n->id) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit">อ่านแล้ว</button>
                            </form>
                        @else
                            <span class="muted">อ่านแล้ว</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">ยังไม่มีแจ้งเตือน</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
