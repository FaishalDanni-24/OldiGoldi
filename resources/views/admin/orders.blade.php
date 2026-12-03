@extends('layouts.admin')

@section('title', 'Pesanan')
@section('heading', 'Pesanan')

@section('content')
@php
    // Data contoh. Nanti diganti dari database.
    $statuses = ['Menunggu pembayaran', 'Dikemas', 'Dikirim', 'Selesai'];
    $orders = [
        ['#OLD-1042', 'Budi Santoso', 'MacBook Pro M1',     'Rp 11.652.000', 'Virtual account',     'Dikemas'],
        ['#OLD-1041', 'Sinta Dewi',   'iPhone 12 128GB',    'Rp 6.452.000',  'E-wallet',            'Menunggu pembayaran'],
        ['#OLD-1040', 'Raka Pratama', 'Sony WH-1000XM4',    'Rp 2.552.000',  'Kartu debit / kredit', 'Dikirim'],
        ['#OLD-1039', 'Lina Marlina', 'Canon EOS 80D Body', 'Rp 7.552.000',  'Virtual account',     'Selesai'],
    ];
@endphp

<div class="toolbar">
    <div class="chips">
        <a href="#" class="chip active">Semua</a>
        @foreach ($statuses as $s)<a href="#" class="chip">{{ $s }}</a>@endforeach
    </div>
    <label class="search">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <input type="search" placeholder="Cari ID atau pelanggan..." aria-label="Cari pesanan">
    </label>
</div>

<section class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Pelanggan</th><th>Barang</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @foreach ($orders as $o)
                <tr>
                    <td class="num">{{ $o[0] }}</td>
                    <td>{{ $o[1] }}</td>
                    <td class="muted">{{ $o[2] }}</td>
                    <td class="num">{{ $o[3] }}</td>
                    <td class="muted">{{ $o[4] }}</td>
                    <td>
                        <div class="field" style="min-width:190px">
                            <select aria-label="Ubah status {{ $o[0] }}">
                                @foreach ($statuses as $s)<option {{ $s === $o[5] ? 'selected' : '' }}>{{ $s }}</option>@endforeach
                            </select>
                        </div>
                    </td>
                    <td><a href="#" class="btn">Detail</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection