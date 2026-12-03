@extends('layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('actions')
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
        <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Tambah barang
    </a>
@endsection

@section('content')
@php
    // Data contoh. Nanti diganti dari database.
    $stats = [
        ['Total produk', '128', '+6 minggu ini'],
        ['Pesanan baru', '23', '8 perlu dikemas'],
        ['Menunggu inspeksi', '9', '3 prioritas'],
        ['Pendapatan bulan ini', 'Rp 86,4 jt', '+12% dari bulan lalu'],
    ];
    $orders = [
        ['#OLD-1042', 'Budi Santoso', 'MacBook Pro M1',     'Rp 11.652.000', 'Dikemas',            'info'],
        ['#OLD-1041', 'Sinta Dewi',   'iPhone 12 128GB',    'Rp 6.452.000',  'Menunggu pembayaran', 'warn'],
        ['#OLD-1040', 'Raka Pratama', 'Sony WH-1000XM4',    'Rp 2.552.000',  'Dikirim',             'ok'],
        ['#OLD-1039', 'Lina Marlina', 'Canon EOS 80D Body', 'Rp 7.552.000',  'Selesai',             ''],
    ];
    $queue = [['iPhone 12 128GB', 'Smartphone', 22], ['Canon EOS 80D Body', 'Kamera', 9], ['Sony WH-1000XM4', 'Audio', 28]];
@endphp

<div class="stats">
    @foreach ($stats as [$label, $value, $note])
        <article class="card stat"><small>{{ $label }}</small><strong>{{ $value }}</strong><span>{{ $note }}</span></article>
    @endforeach
</div>

<div class="split">
    <section class="card">
        <div class="card-head">
            <h2>Pesanan terbaru</h2>
            <a href="{{ route('admin.orders') }}" class="btn">Lihat semua</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>ID</th><th>Pelanggan</th><th>Barang</th><th>Total</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($orders as $o)
                    <tr>
                        <td class="num">{{ $o[0] }}</td><td>{{ $o[1] }}</td><td class="muted">{{ $o[2] }}</td>
                        <td class="num">{{ $o[3] }}</td><td><span class="pill {{ $o[5] }}">{{ $o[4] }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Antrean inspeksi</h2>
            <a href="{{ route('admin.inspections') }}" class="btn">Buka</a>
        </div>
        <div class="queue">
            @foreach ($queue as [$name, $cat, $done])
                <a href="{{ route('admin.inspections') }}" class="q-item">
                    <strong>{{ $name }}</strong>
                    <small>{{ $cat }} &middot; {{ $done }}/30 titik</small>
                    <progress class="bar" value="{{ $done }}" max="30"></progress>
                </a>
            @endforeach
        </div>
    </section>
</div>
@endsection