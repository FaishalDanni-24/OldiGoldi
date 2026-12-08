@extends('layouts.app')

@section('title', 'Tracking | OLDI.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/tracking.css') }}">
@endpush

@php
    // [DEMO] Data pesanan di bawah adalah contoh. Ganti dengan data pesanan pengguna. Lihat INTEGRASI.md
    // Data contoh. Kondisi diatur lewat alamat:
    //   /tracking?profil=1                 belum ada pengiriman
    //   /tracking?profil=1&pesanan=1       ada pengiriman
    $hasOrders = request()->has('pesanan');
    $orders = $hasOrders ? [
        [
            'no'      => 'OLD-240612-0031',
            'date'    => '6 Des 2026',
            'status'  => 'Sedang dikirim',
            'stage'   => 4,
            'courier' => 'JNE Reguler',
            'eta'     => '9 Des 2026',
            'items'   => [
                ['cat' => 'Kamera', 'name' => 'Canon EOS 80D Body', 'qty' => 1, 'price' => 7399000],
            ],
        ],
        [
            'no'      => 'OLD-240609-0017',
            'date'    => '5 Des 2026',
            'status'  => 'Pengemasan',
            'stage'   => 3,
            'courier' => 'SiCepat Halu',
            'eta'     => '10 Des 2026',
            'items'   => [
                ['cat' => 'Smartphone', 'name' => 'iPhone 12 128GB', 'qty' => 1, 'price' => 6299000],
                ['cat' => 'Audio', 'name' => 'Sony WH-1000XM4', 'qty' => 1, 'price' => 2399000],
            ],
        ],
    ] : [];
    $keep = request()->has('profil') ? '?profil=1' : '';
@endphp

@section('content')
<div class="tr">
    <a href="{{ route('explore') . $keep }}" class="tr-back">
        <svg viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
        Kembali ke belanja
    </a>

    <header class="tr-head">
        <span class="tr-eyebrow">Tracking OLDI</span>
        <h1>Pengirimanmu.</h1>
        <p>Lihat semua pesanan yang sedang diproses, dalam perjalanan, atau sudah tiba.</p>
    </header>

    @if (count($orders) === 0)
        <section class="tr-empty">
            <span class="tr-empty-icon">
                {{-- Ikon van pengantar paket (berbeda dari ikon truk di menu) --}}
                <svg viewBox="0 0 48 48">
                    <path d="M4 14h23v20H4z"/>
                    <path d="M27 20h8l7 7v7H27z"/>
                    <circle cx="14" cy="36" r="3.5"/>
                    <circle cx="35" cy="36" r="3.5"/>
                    <path d="M9 21h9M9 26h6"/>
                </svg>
            </span>
            <h2>Belum ada pengiriman</h2>
            <p>Setelah checkout berhasil, pesanan dan progres pengirimannya akan muncul di sini.</p>
            <a href="{{ route('explore') . $keep }}" class="tr-cta">
                Jelajahi produk
                <svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        </section>
    @else
        <section class="tr-list">
            @foreach ($orders as $order)
                @php $total = collect($order['items'])->sum(fn ($i) => $i['price'] * $i['qty']); @endphp
                <article class="tr-order">
                    <div class="tr-order-top">
                        <div>
                            <span class="tr-no">{{ $order['no'] }}</span>
                            <span class="tr-date">Dipesan {{ $order['date'] }}</span>
                        </div>
                        <span class="tr-status {{ $order['status'] === 'Sedang dikirim' ? 'is-ship' : 'is-pack' }}">{{ $order['status'] }}</span>
                    </div>

                    <ul class="tr-items">
                        @foreach ($order['items'] as $item)
                            <li>
                                <span class="tr-thumb"></span>
                                <div class="tr-item-info">
                                    <span class="tr-cat">{{ $item['cat'] }}</span>
                                    <strong>{{ $item['name'] }}</strong>
                                    <span class="tr-qty">{{ $item['qty'] }} unit</span>
                                </div>
                                <span class="tr-price">Rp {{ number_format($item['price'] * $item['qty'], 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="tr-order-foot">
                        <div class="tr-ship">
                            <span>Kurir</span><strong>{{ $order['courier'] }}</strong>
                        </div>
                        <div class="tr-ship">
                            <span>Estimasi tiba</span><strong>{{ $order['eta'] }}</strong>
                        </div>
                        <div class="tr-ship">
                            <span>Total</span><strong>Rp {{ number_format($total, 0, ',', '.') }}</strong>
                        </div>
                        <a href="{{ route('akun.tracking.detail') }}?profil=1&tahap={{ $order['stage'] }}" class="tr-detail">
                            Lihat pengiriman
                            <svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </a>
                    </div>
                </article>
            @endforeach
        </section>
    @endif
</div>
@endsection