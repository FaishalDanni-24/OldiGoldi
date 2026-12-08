@extends('layouts.app')

@section('title', 'Lacak Pengiriman | OLDI.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/tracking-detail.css') }}">
@endpush

@php
    // [DEMO] Data pesanan dan tahap di bawah adalah contoh. Ganti dengan data satu pesanan. Lihat INTEGRASI.md
    // Data contoh. Tahap diatur lewat alamat:
    //   /tracking/detail?profil=1&tahap=3   (1 sampai 5)
    $stage = min(5, max(1, (int) request('tahap', 4)));

    $steps = [
        ['title' => 'Pesanan dibuat',            'desc' => 'Pembayaran diterima dan pesananmu masuk antrean.',                  'time' => '6 Des 2026, 09:12'],
        ['title' => 'Pemeriksaan OLDI',          'desc' => 'Unit lolos 30 titik pemeriksaan dan siap dikemas.',                  'time' => '6 Des 2026, 13:40'],
        ['title' => 'Pengemasan',                'desc' => 'Barang dibungkus aman dan diserahkan ke kurir.',                     'time' => '7 Des 2026, 08:05'],
        ['title' => 'Sedang dikirim',            'desc' => 'Paket dalam perjalanan menuju alamatmu.',                            'time' => '7 Des 2026, 15:30'],
        ['title' => 'Pesanan tiba',              'desc' => 'Paket sudah diterima. Cek barangmu dan nikmati garansinya.',         'time' => '9 Des 2026'],
    ];

    $order = [
        'no'      => 'OLD-240612-0031',
        'courier' => 'JNE Reguler',
        'resi'    => 'JNE0012345678',
        'eta'     => '9 Des 2026',
        'address' => 'Jl. Melati No. 12, Kec. Coblong, Bandung, Jawa Barat 40132',
        'items'   => [
            ['cat' => 'Kamera', 'name' => 'Canon EOS 80D Body', 'qty' => 1, 'price' => 7399000],
        ],
    ];
    $total = collect($order['items'])->sum(fn ($i) => $i['price'] * $i['qty']);
    $keep  = request()->has('profil') ? '?profil=1' : '';
@endphp

@section('content')
<div class="td">
    <a href="{{ route('akun.tracking') . $keep . ($keep ? '&' : '?') . 'pesanan=1' }}" class="td-back">
        <svg viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
        Kembali ke pengiriman
    </a>

    <header class="td-head">
        <h1>Lacak pesanan</h1>
        <p class="td-no">{{ $order['no'] }}</p>
    </header>

    <div class="td-grid">
        {{-- Progres --}}
        <section class="td-card td-progress">
            <h2>Progres pesanan</h2>
            <ol class="td-steps">
                @foreach ($steps as $i => $step)
                    @php
                        $n = $i + 1;
                        $state = $n < $stage ? 'is-done' : ($n === $stage ? 'is-now' : 'is-next');
                    @endphp
                    <li class="td-step {{ $state }} {{ $n === 5 && $stage === 5 ? 'is-final' : '' }}">
                        <span class="td-dot">
                            @if ($n < $stage || ($n === $stage && $stage === 5))
                                <svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                            @endif
                        </span>
                        <div class="td-step-body">
                            <strong>{{ $step['title'] }}</strong>
                            <p>{{ $step['desc'] }}</p>
                            @if ($n <= $stage)
                                <time>{{ $step['time'] }}</time>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Ringkasan --}}
        <aside class="td-side">
            <section class="td-card">
                <h2>Pengiriman</h2>
                <dl class="td-info">
                    <div><dt>Kurir</dt><dd>{{ $order['courier'] }}</dd></div>
                    <div>
                        <dt>Nomor resi</dt>
                        <dd class="td-resi">{{ $order['resi'] }}</dd>
                    </div>
                    <div><dt>Dikirim ke</dt><dd>{{ $order['address'] }}</dd></div>
                </dl>
            </section>

            <section class="td-card">
                <h2>Barang</h2>
                <ul class="td-items">
                    @foreach ($order['items'] as $item)
                        <li>
                            <span class="td-thumb"></span>
                            <div>
                                <span class="td-cat">{{ $item['cat'] }}</span>
                                <strong>{{ $item['name'] }}</strong>
                                <span class="td-qty">{{ $item['qty'] }} unit</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="td-total"><span>Total</span><strong>Rp {{ number_format($total, 0, ',', '.') }}</strong></div>
            </section>
        </aside>
    </div>
</div>
@endsection