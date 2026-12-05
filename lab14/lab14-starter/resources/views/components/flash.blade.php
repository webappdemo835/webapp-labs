{{-- ข้อความ flash: อยู่ใน session ถึงคำขอถัดไปครั้งเดียว (ตั้งด้วย ->with('status', ...)) --}}
@if (session('status'))
    <div class="flash flash-ok" role="status">{{ session('status') }}</div>
@endif
