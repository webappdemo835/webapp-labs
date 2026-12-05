@extends('layouts.app')

@section('title', $task->title)

@section('content')
    <div class="card">
        <h1>{{ $task->title }}</h1>
        <table>
            <tr><th>โปรเจกต์</th><td>{{ $task->project->name }}</td></tr>
            <tr><th>สถานะ</th><td><span class="badge badge-{{ $task->status }}">{{ $task->status }}</span></td></tr>
            <tr><th>ผู้รับผิดชอบ</th><td>{{ $task->assignee?->name ?? '-' }}</td></tr>
            <tr><th>กำหนดส่ง</th><td>{{ $task->due_date?->format('Y-m-d') ?? '-' }}</td></tr>
            <tr><th>แท็ก</th><td>{{ $task->tags->pluck('name')->join(', ') ?: '-' }}</td></tr>
        </table>

        <div class="actions">
            <a class="button secondary" href="{{ route('tasks.index') }}">กลับไปรายการงาน</a>
            @can('update', $task)
                <a class="button" href="{{ route('tasks.edit', $task) }}">แก้ไขงาน</a>
            @endcan
            @can('delete', $task)
                {{-- ถามยืนยันด้วย public/js/confirm.js (data-confirm) แทนตัวจัดการเหตุการณ์ในแท็กที่ CSP บล็อก --}}
                <form class="inline" method="POST" action="{{ route('tasks.destroy', $task) }}"
                      data-confirm="ลบงานนี้และไฟล์แนบทั้งหมด?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="danger">ลบงาน</button>
                </form>
            @endcan
        </div>
    </div>

    @can('changeStatus', $task)
        <div class="card">
            <h2>เปลี่ยนสถานะ</h2>
            <form method="POST" action="{{ route('tasks.status', $task) }}">
                @csrf
                @method('PATCH')
                <div class="form-row">
                    <label for="status">สถานะใหม่</label>
                    <select id="status" name="status">
                        @foreach (['todo', 'doing', 'done'] as $s)
                            <option value="{{ $s }}" @selected($s === old('status', App\Models\Task::NEXT_STATUS[$task->status] ?? $task->status))>{{ $s }}</option>
                        @endforeach
                    </select>
                    @error('status') <div class="error">{{ $message }}</div> @enderror
                </div>
                <button type="submit">บันทึกสถานะ</button>
            </form>
        </div>
    @endcan

    <div class="card">
        <h2>ไฟล์แนบ</h2>
        <ul class="files">
            @forelse ($task->attachments as $file)
                <li>
                    @if ($file->thumbnail_status === 'ready')
                        <img class="thumb" src="{{ route('attachments.thumbnail', $file) }}" alt="ภาพย่อของ {{ $file->original_name }}">
                    @else
                        <span class="thumb">{{ ['none' => 'PDF', 'pending' => 'กำลังทำภาพย่อ', 'failed' => 'ทำภาพย่อไม่ได้'][$file->thumbnail_status] ?? '' }}</span>
                    @endif
                    <div>
                        <a href="{{ route('attachments.download', $file) }}">{{ $file->original_name }}</a>
                        <div class="muted">{{ number_format($file->size / 1048576, 2) }} MiB · {{ $file->mime_type }} · โดย {{ $file->uploader?->name ?? '-' }}</div>
                    </div>
                    @can('delete', $file)
                        <form class="inline" method="POST" action="{{ route('attachments.destroy', $file) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="danger">ลบไฟล์</button>
                        </form>
                    @endcan
                </li>
            @empty
                <li class="muted">ยังไม่มีไฟล์แนบ</li>
            @endforelse
        </ul>

        @can('create', [App\Models\Attachment::class, $task])
            <form method="POST" action="{{ route('attachments.store', $task) }}" enctype="multipart/form-data" class="actions">
                @csrf
                <input type="file" name="file" accept=".pdf,.png,.jpg,.jpeg,.webp">
                <button type="submit">แนบไฟล์</button>
                <span class="muted">pdf, png, jpg, webp ไม่เกิน 5 MiB · รูปไม่เกิน 4000 × 4000 px</span>
            </form>
            @error('file') <div class="error">{{ $message }}</div> @enderror
        @endcan
    </div>
@endsection
