<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'ระบบจัดการงาน') · Taskboard</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    {{-- สคริปต์เป็นไฟล์ของแอปเอง (ไม่มี inline script) จึงใช้ได้ภายใต้ CSP script-src 'self' --}}
    <script src="{{ asset('js/confirm.js') }}" defer></script>
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('tasks.index') }}">Taskboard</a>
        <nav>
            @auth
                <a href="{{ route('tasks.index') }}">รายการงาน</a>
                @can('create', App\Models\Task::class)
                    <a href="{{ route('tasks.create') }}">เพิ่มงาน</a>
                @endcan
                @can('create', App\Models\Project::class)
                    <a href="{{ route('projects.create') }}">สร้างโปรเจกต์</a>
                @endcan
                <a href="{{ route('settings.tokens.index') }}">API Token</a>
                <a class="bell" href="{{ route('notifications.index') }}">แจ้งเตือน {{ auth()->user()->unreadNotifications()->count() }}</a>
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
