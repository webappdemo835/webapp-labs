<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'ระบบจัดการงานฉบับจำลอง') · vulnlab</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <x-lab-warning />
    <header class="topbar vuln">
        <a class="brand" href="{{ route('tasks.index') }}">ระบบจัดการงานฉบับจำลอง</a>
        <nav>
            @auth
                <a href="{{ route('tasks.index') }}">รายการงาน</a>
                <a href="{{ route('tasks.search') }}">ค้นหางาน</a>
                <span class="who">{{ auth()->user()->name }} ({{ auth()->user()->role }})</span>
                <form class="inline" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="secondary">ออกจากระบบ</button>
                </form>
            @endauth
            @guest
                <a href="{{ route('login') }}">เข้าสู่ระบบ</a>
            @endguest
        </nav>
    </header>

    <main class="container">
        <x-flash />
        @yield('content')
    </main>
</body>
</html>
