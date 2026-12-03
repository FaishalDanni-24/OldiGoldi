@extends('layouts.admin')

@section('title', 'Produk')
@section('heading', 'Produk')

@section('actions')
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
        <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Tambah barang
    </a>
@endsection

@section('content')
@php
    // Data contoh. 'image' berisi URL foto dari internet (kosong = pakai kotak pengganti).
    $products = [
        ['name' => 'iPhone 12 128GB',        'cat' => 'Smartphone', 'badge' => 'Grade A',        'price' => 6299000,  'old' => 7499000,  'ready' => true,  'checked' => true,  'image' => ''],
        ['name' => 'MacBook Pro M1',         'cat' => 'Laptop',     'badge' => 'Like new',       'price' => 11499000, 'old' => 13999000, 'ready' => true,  'checked' => true,  'image' => ''],
        ['name' => 'Canon EOS 80D Body',     'cat' => 'Kamera',     'badge' => 'Shutter rendah', 'price' => 7399000,  'old' => 8299000,  'ready' => true,  'checked' => false, 'image' => ''],
        ['name' => 'Sony WH-1000XM4',        'cat' => 'Audio',      'badge' => 'Bestseller',     'price' => 2399000,  'old' => 2899000,  'ready' => false, 'checked' => true,  'image' => ''],
        ['name' => 'Samsung Galaxy S21',     'cat' => 'Smartphone', 'badge' => 'Grade A',        'price' => 5199000,  'old' => 6299000,  'ready' => true,  'checked' => false, 'image' => ''],
        ['name' => 'IBM PC Retro',           'cat' => 'Komputer',   'badge' => 'Refurbished',    'price' => 4850000,  'old' => 5500000,  'ready' => true,  'checked' => true,  'image' => ''],
    ];
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
@endphp

<div class="toolbar">
    <div class="chips">
        <a href="#" class="chip active">Semua</a>
        <a href="#" class="chip">Smartphone</a>
        <a href="#" class="chip">Laptop</a>
        <a href="#" class="chip">Kamera</a>
        <a href="#" class="chip">Audio</a>
        <a href="#" class="chip">Komputer</a>
    </div>
    <label class="search">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <input type="search" placeholder="Cari barang..." aria-label="Cari barang">
    </label>
</div>

<section class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Barang</th><th>Kondisi</th><th>Harga</th><th>Stok</th><th>Inspeksi</th><th>Aksi</th></tr></thead>
            <tbody>
            @foreach ($products as $p)
                <tr>
                    <td>
                        <div class="prod">
                            <div class="thumb">
                                @if ($p['image'])
                                    <img src="{{ $p['image'] }}" alt="{{ $p['name'] }}" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">
                                @else
                                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/></svg>
                                @endif
                            </div>
                            <div><strong>{{ $p['name'] }}</strong><small>{{ $p['cat'] }}</small></div>
                        </div>
                    </td>
                    <td><span class="pill">{{ $p['badge'] }}</span></td>
                    <td class="num">
                        {{ $rp($p['price']) }}<span class="old">{{ $rp($p['old']) }}</span>
                        <span class="pill info">-{{ round((1 - $p['price'] / $p['old']) * 100) }}%</span>
                    </td>
                    <td><span class="pill {{ $p['ready'] ? 'ok' : 'bad' }}">{{ $p['ready'] ? 'Tersedia' : 'Habis' }}</span></td>
                    <td><span class="pill {{ $p['checked'] ? 'ok' : 'warn' }}">{{ $p['checked'] ? 'OLDI Checked' : 'Belum dicek' }}</span></td>
                    <td>
                        <div class="row-actions">
                            <a href="{{ route('admin.products.create') }}" class="btn icon-btn" aria-label="Edit"><svg viewBox="0 0 24 24" width="16" height="16"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg></a>
                            <button type="button" class="btn btn-danger icon-btn" aria-label="Hapus"><svg viewBox="0 0 24 24" width="16" height="16"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg></button>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection