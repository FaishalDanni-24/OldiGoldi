@extends('layouts.app')

@section('title', 'Checkout | OLDI.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/checkout.css') }}">
@endpush

@section('content')
@php
    // Data cmn contoh.
    // liatnya bisa make 2 kondisi: /checkout (belum ada profil) dan /checkout?profil=1 (sudah ada profil)
    $hasProfile = request()->has('profil');

    $items = [
        ['cat' => 'Laptop', 'name' => 'MacBook Pro M1', 'price' => 11499000, 'qty' => 1],
    ];
    $fees = [
        ['label' => 'Ongkos pengiriman',                'amount' => 0],
        ['label' => 'Inspeksi 30+ titik',               'amount' => 49000],
        ['label' => 'Perbaikan & rekondisi barang bekas', 'amount' => 85000],
        ['label' => 'Proteksi kemasan',                 'amount' => 19000],
    ];
    $profile = [
        'name'    => 'Budi Santoso',
        'phone'   => '0812 3456 7890',
        'address' => 'Jl. Melati No. 12, RT 03/RW 05, Kelurahan Sukamaju, Kecamatan Contoh, Kota Contoh 12345',
    ];
    $payments = [
        ['name' => 'Virtual account',     'desc' => 'BCA, Mandiri, BNI, BRI'],
        ['name' => 'E-wallet',            'desc' => 'GoPay, OVO, DANA, ShopeePay'],
        ['name' => 'Kartu debit / kredit', 'desc' => 'Visa dan Mastercard'],
    ];

    $warranties = ['30 hari', '60 hari', '90 hari', 'Tanpa garansi'];
    $warrantySelected = '90 hari';

    $units    = collect($items)->sum('qty');
    $subtotal = collect($items)->sum(fn ($i) => $i['price'] * $i['qty']);
    $total    = $subtotal + collect($fees)->sum('amount');
    $rp       = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
@endphp

<section class="co">
    <a href="{{ url('/explore') }}" class="co-back">
        <svg viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
        Kembali ke belanja
    </a>

    <div class="co-head">
        <h1>Checkout.</h1>
    </div>

    <div class="co-grid">
        {{-- Kolom kiri --}}
        <div class="co-main">

            {{-- Pesananmu --}}
            <section class="co-card">
                <div class="co-card-head line">
                    <h2 class="co-title">Pesanan Pilihan</h2>
                    <span class="co-tag">OLDI Checked</span>
                </div>
                @foreach ($items as $item)
                <div class="co-item">
                    <div class="co-thumb">
                        <svg viewBox="0 0 24 24" width="30" height="30"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/></svg>
                    </div>
                    <div class="co-item-info">
                        <small>{{ $item['cat'] }}</small>
                        <h3>{{ $item['name'] }}</h3>
                        <p>{{ $item['qty'] }} unit &times; {{ $rp($item['price']) }}</p>
                    </div>
                    <strong class="co-item-price">{{ $rp($item['price'] * $item['qty']) }}</strong>
                </div>
                @endforeach
            </section>

            {{-- Pengiriman --}}
            <section class="co-card co-ship">
                <div class="co-ship-head">
                    <div>
                        <p class="co-ship-title">
                            <svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            Alamat Pengiriman
                        </p>
                        <h2>Menggunakan data Profile Settings</h2>
                    </div>
                    @unless ($hasProfile)
                        <span class="co-tag warn">Belum lengkap</span>
                    @endunless
                </div>

                @if ($hasProfile)
                    <div class="co-address">
                        <strong>{{ $profile['name'] }}</strong>
                        <span>{{ $profile['phone'] }}</span>
                        <p>{{ $profile['address'] }}</p>
                    </div>
                @else
                    <p class="co-note">Informasi kontak dan alamat tidak perlu diisi ulang saat checkout.</p>
                    <a href="#" class="co-outline-btn">Login untuk atur pengiriman</a>
                @endif
            </section>

            {{-- Metode pembayaran --}}
            <section class="co-card co-method">
                <div class="co-method-head">
                    <h2>Metode pembayaran</h2>
                </div>
                <div class="co-options">
                    @foreach ($payments as $i => $p)
                    <div class="co-option {{ $i === 0 ? 'active' : '' }}">
                        <span class="co-radio"></span>
                        <div>
                            <strong>{{ $p['name'] }}</strong>
                            <small>{{ $p['desc'] }}</small>
                        </div>
                    </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Ringkasan --}}
        <aside class="co-summary">
            <div class="co-total-top">
                <p class="co-eyebrow">Total pembayaran</p>
                <p class="co-amount">{{ $rp($total) }}</p>
                <p class="co-sub">Sudah termasuk seluruh layanan OLDI</p>
            </div>

            <div class="co-summary-body">
                <h3>Rincian biaya</h3>
                <div class="co-rows">
                    <div class="co-row"><span>Harga barang ({{ $units }} unit)</span><strong>{{ $rp($subtotal) }}</strong></div>
                    @foreach ($fees as $f)
                    <div class="co-row"><span>{{ $f['label'] }}</span><strong>{{ $f['amount'] > 0 ? $rp($f['amount']) : 'Gratis' }}</strong></div>
                    @endforeach
                </div>

                <div class="co-extra">
                    <h4>Rincian tambahan</h4>
                    <p class="co-extra-label">Garansi</p>
                    <div class="co-warranty">
                        @foreach ($warranties as $w)
                            <span class="co-wopt {{ $w === $warrantySelected ? 'active' : '' }}">{{ $w }}</span>
                        @endforeach
                    </div>
                </div>

                <div class="co-total-row">
                    <span>Total</span>
                    <strong>{{ $rp($total) }}</strong>
                </div>

                <button type="button" class="co-pay" {{ $hasProfile ? '' : 'disabled' }}>
                    Bayar {{ $rp($total) }}
                    <svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </button>

                @unless ($hasProfile)
                    <p class="co-warn">Lengkapi Profile Settings sebelum membayar.</p>
                @endunless
            </div>
        </aside>
    </div>
</section>
@endsection