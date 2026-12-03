<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') | OLDI. Admin</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="admin">
@php
    // Menu sidebar ditulis sekali di sini. Tambah halaman baru cukup tambah satu baris.
    $menu = [
        ['admin.dashboard',   'Dashboard',        '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>'],
        ['admin.products',    'Produk',           '<path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5M12 13v8"/>'],
        ['admin.inspections', 'Cek & Tes',        '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>'],
        ['admin.orders',      'Pesanan',          '<path d="M6 2h12v20l-3-2-3 2-3-2-3 2V2z"/><path d="M9 8h6M9 12h6"/>'],
        ['admin.settings',    'Pengaturan',       '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>'],
    ];
@endphp

<div class="shell">
    <aside class="sidebar">
        <a href="{{ route('admin.dashboard') }}" class="brand">OLDI<span>.</span><em>Admin</em></a>

        <nav class="side-nav">
            @foreach ($menu as [$route, $label, $icon])
                <a href="{{ route($route) }}" class="side-link {{ request()->routeIs($route, $route . '.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24">{!! $icon !!}</svg>
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="side-foot">
            <a href="{{ url('/') }}" class="side-link">
                <svg viewBox="0 0 24 24"><path d="M7 17L17 7M8 7h9v9"/></svg>
                Lihat situs
            </a>
            <div class="me">
                <span class="avatar">A</span>
                <div><strong>Admin OLDI</strong><small>admin@oldi.id</small></div>
            </div>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <h1>@yield('heading')</h1>
            <div class="topbar-actions">@yield('actions')</div>
        </header>
        <main class="content">
            @yield('content')
        </main>
    </div>
</div>

<script src="{{ asset('js/app.js') }}"></script>

@stack('scripts')
</body>
</html>