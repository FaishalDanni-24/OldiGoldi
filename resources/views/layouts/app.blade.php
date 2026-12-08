@php
    // [DEMO] Seluruh blok @php ini adalah data contoh dan penanda alamat. Lihat INTEGRASI.md.
    // Data contoh. Kondisi diatur lewat alamat (tanpa JavaScript):
    //   ?profil=1                    sudah login
    //   ?profil=1&menu=1             menu profil terbuka
    //   ?profil=1&settings=1         jendela Settings terbuka
    //   ?keranjang=1                 laci keranjang berisi barang
    //   ?keranjang=kosong            laci keranjang kosong
    $loggedIn     = request()->has('profil') || session('demo.profil', false);   // [DEMO] ganti: status login sungguhan
    $user         = ['name' => 'Budi Santoso', 'email' => 'budi@email.com', 'phone' => '0812 3456 7890'];   // [DEMO] ganti: data pengguna dari API
    $base         = url()->current();
    $link         = function (array $extra = []) use ($loggedIn, $base) {
        $params = array_merge(request()->has('profil') ? ['profil' => 1] : [], $extra);
        return $base . ($params ? '?' . http_build_query($params) : '');
    };
    $cartOpen     = request()->has('keranjang');
    // [DEMO] ganti: isi keranjang dari window.OG.api.cart()
    $cartItems    = request('keranjang') === 'kosong' ? [] : [
        ['cat' => 'Kamera', 'name' => 'Canon EOS 80D Body', 'price' => 7399000, 'qty' => 1],
    ];
    $cartCount    = collect($cartItems)->sum('qty');
    $cartTotal    = collect($cartItems)->sum(fn ($i) => $i['price'] * $i['qty']);
    $menuOpen     = $loggedIn && request()->has('menu');
    $settingsOpen = $loggedIn && request()->has('settings');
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
<body class="{{ $cartOpen ? 'cart-open' : '' }} {{ $settingsOpen ? 'auth-open' : '' }}">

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
            @if ($loggedIn)
                <div class="user-menu">
                    <a href="{{ $menuOpen ? $link() : route('akun.menu') }}" class="nav-user {{ $menuOpen ? 'is-open' : '' }}">
                        <span class="avatar">{{ mb_strtoupper(mb_substr($user['name'], 0, 1)) }}</span>
                        <span class="user-name">{{ $user['name'] }}</span>
                    </a>
                    <div class="user-dropdown" role="menu" {{ $menuOpen ? '' : 'hidden' }}>
                        <a href="{{ route('akun.tracking') }}" role="menuitem">
                            <svg viewBox="0 0 24 24"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                            Tracking
                        </a>
                        <a href="{{ route('akun.settings') }}" role="menuitem">
                            <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                            Settings
                        </a>
                        <a href="{{ route('akun.logout') }}" role="menuitem" class="danger">
                            <svg viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
                            Logout
                        </a>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="nav-login">
                    <svg viewBox="0 0 24 24" width="18" height="18"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                    Login
                </a>
            @endif

            <a href="{{ $cartOpen ? $link() : route('akun.keranjang') }}" class="nav-bag" aria-label="Keranjang">
                <svg viewBox="0 0 24 24" width="18" height="18"><path d="M6 8h12l1 13H5L6 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
                @if ($cartOpen && $cartCount > 0)
                    <span class="bag-count">{{ $cartCount }}</span>
                @endif
            </a>
        </div>
    </div>

    @yield('subnav')
</header>

<main>
    @yield('content')
</main>

@include('partials.cart')

@if ($loggedIn)
    @include('partials.settings')
@endif

<script src="{{ asset('js/app.js') }}"></script>

@stack('scripts')

</body>
</html>