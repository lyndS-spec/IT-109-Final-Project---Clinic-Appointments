<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Clinic Appointments') · {{ config('app.name') }}</title>
    <style>
        :root {
            --bg: #dfe9e5; --surface: #f5f9f7; --field: #f9fbfa; --side: #e9f1ee; --ink: #17302e; --muted: #4a5d5a;
            --line: #bccfca; --accent: #0b6e6a; --accent-dark: #084f4c; --accent-soft: #e0f0ee;
            --danger: #b42318; --danger-soft: #fdecea; --ok-soft: #e4f4e8; --ok: #1d6b34;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--ink); line-height: 1.5;
               font: 15px/1.6 "Bahnschrift", "Trebuchet MS", "Segoe UI", system-ui, -apple-system, Roboto, sans-serif; }
        a { color: var(--accent); }
        header.top { background: var(--accent); border-bottom: 1px solid var(--accent-dark); }
        .bar { max-width: 1240px; margin: 0 auto; padding: 14px 20px; display: flex;
               align-items: center; gap: 20px; flex-wrap: wrap; }
        .brand { font-weight: 700; font-size: 1.1rem; color: #fff; text-decoration: none; margin-right: auto; }
        .nav a { margin-right: 16px; padding: 4px 0; text-decoration: none; color: #cfe6e3; font-weight: 600; border-bottom: 2px solid transparent; }
        .nav a:hover { color: #fff; }
        .nav a.on { color: #fff; border-bottom-color: #fff; }
        header.top a.muted { color: #e0f0ee; font-weight: 600; text-decoration: none; }
        header.top a.muted:hover { color: #fff; text-decoration: underline; }
        header.top .btn { background: rgba(255,255,255,.12); color: #fff; border-color: rgba(255,255,255,.55); }
        header.top .btn:hover { background: rgba(255,255,255,.24); border-color: #fff; }
        header.top a:focus-visible, header.top .btn:focus-visible { outline: 3px solid #fff; outline-offset: 2px; }
        main { max-width: 1240px; margin: 0 auto; padding: 28px 20px 60px; }
        h1 { font-size: 1.6rem; margin: 0 0 4px; }
        .sub { color: var(--muted); margin: 0 0 24px; }
        .head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 20px; }
        .card { background: var(--surface); border: 1px solid var(--line); border-radius: 8px; padding: 20px; box-shadow: 0 1px 2px rgba(23,48,46,.06); }
        .btn { display: inline-block; border: 1px solid var(--line); background: var(--surface); color: var(--ink);
               padding: 8px 14px; border-radius: 6px; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn:hover { border-color: var(--accent); }
        .btn-primary { background: var(--accent); border-color: var(--accent); color: #fff; }
        .btn-primary:hover { background: var(--accent-dark); }
        .btn-danger { color: var(--danger); }
        .btn-danger:hover { border-color: var(--danger); }
        .btn-small { padding: 5px 10px; font-size: .9rem; }
        .alert { padding: 12px 14px; border-radius: 6px; margin-bottom: 18px; }
        .alert-ok { background: var(--ok-soft); color: var(--ok); }
        .alert-err { background: var(--danger-soft); color: var(--danger); }
        .alert-err ul { margin: 0; padding-left: 18px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 12px 10px; border-bottom: 1px solid var(--line); vertical-align: top; }
        th { color: var(--muted); font-size: .9rem; font-weight: 600; }
        tr:last-child td { border-bottom: 0; }
        .nw { white-space: nowrap; }
        table.list { min-width: 900px; }
        table.list td, table.list th { padding: 16px 16px; }
        table.list .actions { flex-wrap: nowrap; }
        .badge { white-space: nowrap; display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: .85rem; font-weight: 600; }
        .badge-on { background: var(--ok-soft); color: var(--ok); }
        .badge-off { background: #eceeee; color: var(--muted); }
        .days span { display: inline-block; background: var(--accent-soft); color: var(--accent-dark);
                     border-radius: 4px; padding: 0 6px; margin: 0 4px 4px 0; font-size: .85rem; font-weight: 600; }
        .muted { color: var(--muted); font-size: .92rem; }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; }
        label.f { display: block; font-weight: 400; margin-bottom: 4px; }
        input[type=text], input[type=email], input[type=password], input[type=time], select {
            width: 100%; padding: 9px 10px; border: 1px solid var(--line); border-radius: 6px; font: inherit; background: var(--field); }
        input:focus, select:focus, .btn:focus-visible { outline: 3px solid #86c9c4; outline-offset: 1px; }
        .grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .field { margin-bottom: 16px; }
        .err { color: var(--danger); font-size: .9rem; margin-top: 4px; }
        .sched td { padding: 8px 6px; }
        .sched input[type=time] { width: 120px; }
        .check { display: flex; align-items: center; gap: 8px; font-weight: 600; }
        .check input { width: 18px; height: 18px; }
        .pw { position: relative; }
        .pw input { padding-right: 70px; }
        .pw button { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); border: 0; background: none;
                     color: var(--accent); font: inherit; font-weight: 600; cursor: pointer; padding: 4px 8px; border-radius: 4px; }
        .sched select { width: 130px; display: inline-block; }
        .center { min-height: 100vh; display: grid; place-items: center; padding: 20px; }
        .login { width: 100%; max-width: 380px; }
        @media (max-width: 600px) { .grid2 { grid-template-columns: 1fr; } }
    </style>
    @stack('styles')
</head>
<body>
@hasSection('bare')
    @yield('bare')
@else
    <header class="top">
        <div class="bar">
            <a class="brand" href="{{ url('/') }}">{{ config('app.name') }}</a>
            @auth
                <nav class="nav">
                    <a href="{{ route('admin.doctors.index') }}" class="{{ request()->routeIs('admin.doctors.*') ? 'on' : '' }}">Doctors</a>
                    <a href="{{ route('admin.appointments.index') }}" class="{{ request()->routeIs('admin.appointments.*') ? 'on' : '' }}">Appointments</a>
                    <a href="{{ route('admin.google.index') }}" class="{{ request()->routeIs('admin.google.*') ? 'on' : '' }}">Google &amp; Email</a>
                </nav>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="btn btn-small" type="submit">Log out</button>
                </form>
            @endauth
            @guest
                <a class="muted" href="{{ route('login') }}">Staff login</a>
            @endguest
        </div>
    </header>
    <main>
        @if (session('status'))
            <div class="alert alert-ok">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>
    @stack('scripts')
@endif
</body>
</html>
