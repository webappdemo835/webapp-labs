{{-- หน้า error ไม่ใช้ layout หลัก (ไม่เรียกฐานข้อมูล/ผู้ใช้) และไม่แสดงรายละเอียดภายในของระบบ (APP_DEBUG=false) --}}
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · vulnlab</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <x-lab-warning />
    <header class="topbar vuln"><a class="brand" href="{{ url('/tasks') }}">ระบบจัดการงานฉบับจำลอง</a></header>
    <main class="container">
        <div class="card">
            <h1>@yield('code') · @yield('heading')</h1>
            <p>@yield('detail')</p>
            <p><a class="button" href="{{ url('/tasks') }}">กลับไปหน้ารายการงาน</a></p>
        </div>
    </main>
</body>
</html>
