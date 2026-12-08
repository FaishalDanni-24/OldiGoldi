@php
    $base     = url()->current();
    $link     = function (array $extra = []) use ($base) {
        return $base . ($extra ? '?' . http_build_query($extra) : '');
    };
    $cartOpen = request()->has('keranjang');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'OLDI.')</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('css/account.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cart.css') }}">
    <link rel="stylesheet" href="{{ asset('css/search.css') }}">
    @stack('styles')
</head>
<body class="{{ $cartOpen ? 'cart-open' : '' }}">

<header class="site-header">
    <div class="navbar">
        <nav class="navbar-left">
            <a href="{{ route('home') }}" class="logo">OLDI<span>.</span></a>
            <a href="{{ route('home') }}" class="nav-link {{ request()->is('/') ? 'active' : '' }}">Home</a>
            <a href="{{ route('explore') }}" class="nav-link {{ request()->is('explore') ? 'active' : '' }}">Explore</a>
            <a href="#" class="nav-link">About</a>
        </nav>

        @hasSection('search')
        <div class="nav-search-wrap">
            <label class="nav-search">
                <svg viewBox="0 0 24 24" width="17" height="17"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                <input type="search" placeholder="Cari smartphone, laptop, kamera..." aria-label="Cari produk" autocomplete="off">
            </label>

            {{-- Saran pencarian (contoh tampilan). Muncul saat kotak pencarian diklik atau diketik.
                 Nanti isi daftarnya diganti hasil dari database. --}}
            <div class="search-suggest" id="search-suggest">
                <p class="suggest-label">Saran pencarian</p>
                <a href="{{ route('explore') }}" class="suggest-item">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    <span>ma<b>cbook pro m1</b></span><small>Laptop</small>
                </a>
                <a href="{{ route('explore') }}" class="suggest-item">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                    <span>ma<b>cbook air m2</b></span><small>Laptop</small>
                </a>
                <a href="{{ route('explore') }}" class="suggest-item">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                    <span>ma<b>c mini</b></span><small>Komputer</small>
                </a>
            </div>
        </div>
        @endif

        <div class="navbar-right">
            <div class="user-menu" id="nav-user-menu" hidden>
                <a href="{{ route('akun.menu') }}" class="nav-user" id="nav-user-link">
                    <span class="avatar" id="nav-user-avatar">U</span>
                    <span class="user-name" id="nav-user-name"></span>
                </a>
                <div class="user-dropdown" role="menu" id="nav-user-dropdown" hidden>
                    <a href="{{ route('akun.tracking') }}" role="menuitem">
                        <svg viewBox="0 0 24 24"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                        Tracking
                    </a>
                    <a href="{{ route('akun.settings') }}" role="menuitem">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                        Settings
                    </a>
                    <a href="{{ route('akun.logout') }}" role="menuitem" class="danger" id="nav-logout">
                        <svg viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
                        Logout
                    </a>
                </div>
            </div>
            <a href="{{ route('login') }}" class="nav-login" id="nav-login">
                <svg viewBox="0 0 24 24" width="18" height="18"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                Login
            </a>

            <a href="{{ $cartOpen ? $link() : route('akun.keranjang') }}" class="nav-bag" id="nav-bag" aria-label="Keranjang">
                <svg viewBox="0 0 24 24" width="18" height="18"><path d="M6 8h12l1 13H5L6 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
                <span class="bag-count" id="nav-cart-count" hidden>0</span>
            </a>
        </div>
    </div>

    @yield('subnav')
</header>

<main>
    @yield('content')
</main>

@include('partials.cart')
@include('partials.settings')

<script src="{{ asset('js/app.js') }}"></script>

@stack('scripts')

</body>
</html>