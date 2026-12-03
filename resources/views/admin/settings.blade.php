@extends('layouts.admin')

@section('title', 'Pengaturan')
@section('heading', 'Pengaturan')

@section('actions')
    <button type="button" class="btn btn-primary">Simpan perubahan</button>
@endsection

@section('content')
@php
    // Nilai awal sama dengan halaman checkout pengguna.
    $fees = [['Ongkos pengiriman (0 = gratis)', 0], ['Inspeksi 30+ titik', 49000], ['Perbaikan & rekondisi barang bekas', 85000], ['Proteksi kemasan', 19000]];
    $warranties = ['30 hari', '60 hari', '90 hari', 'Tanpa garansi'];
    $payments = [['Virtual account', 'BCA, Mandiri, BNI, BRI'], ['E-wallet', 'GoPay, OVO, DANA, ShopeePay'], ['Kartu debit / kredit', 'Visa dan Mastercard']];
    $contacts = [['WhatsApp', '+62 812 3456 7890'], ['Instagram', '@oldi.electronics'], ['Skype', 'oldi.support']];
@endphp

<div class="form-grid">
    <div class="stack">
        <section class="card">
            <div class="card-head"><h2>Biaya layanan (Rp)</h2></div>
            <div class="fields">
                @foreach ($fees as $i => [$label, $value])
                    <div class="field"><label for="fee{{ $i }}">{{ $label }}</label><input id="fee{{ $i }}" type="number" min="0" value="{{ $value }}"></div>
                @endforeach
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Kontak toko</h2></div>
            <div class="fields">
                @foreach ($contacts as $i => [$label, $value])
                    <div class="field {{ $i === 2 ? 'full' : '' }}"><label for="ct{{ $i }}">{{ $label }}</label><input id="ct{{ $i }}" type="text" value="{{ $value }}"></div>
                @endforeach
            </div>
        </section>
    </div>

    <div class="stack">
        <section class="card">
            <div class="card-head"><h2>Pilihan garansi</h2></div>
            <div class="card-body">
                @foreach ($warranties as $w)
                    <label class="check"><input type="checkbox" checked>{{ $w }}</label>
                @endforeach
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Metode pembayaran</h2></div>
            <div class="card-body">
                @foreach ($payments as [$name, $desc])
                    <div class="switch-row">
                        <div><strong>{{ $name }}</strong><small>{{ $desc }}</small></div>
                        <label class="switch"><input type="checkbox" checked><span></span></label>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection