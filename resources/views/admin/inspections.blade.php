@extends('layouts.admin')

@section('title', 'Cek & Tes')
@section('heading', 'Cek & Tes')

@section('content')
@php
    // Data contoh. Centang di bawah baru tampilan, belum tersimpan.
    $queue = [['iPhone 12 128GB', 'Smartphone', 18], ['Canon EOS 80D Body', 'Kamera', 9], ['Sony WH-1000XM4', 'Audio', 28]];
    $groups = [
        ['Layar',           ['Dead pixel', 'Sentuhan responsif', 'Kecerahan', 'Warna merata', 'Burn-in', 'Retak & goresan']],
        ['Baterai',         ['Kesehatan baterai', 'Siklus pengisian', 'Pengisian cepat', 'Suhu saat dipakai', 'Uji pakai 1 jam', 'Charger asli']],
        ['Kamera & audio',  ['Kamera belakang', 'Kamera depan', 'Flash', 'Speaker', 'Mikrofon', 'Earpiece']],
        ['Port & jaringan', ['Port pengisian', 'Wi-Fi', 'Bluetooth', 'SIM & sinyal', 'GPS', 'Sensor']],
        ['Fisik & sistem',  ['Bodi & frame', 'Tombol fisik', 'Kebersihan', 'Reset pabrik', 'Versi sistem', 'Kunci akun']],
    ];
    $done = range(1, 18);
@endphp

<div class="insp">
    <section class="card">
        <div class="card-head"><h2>Antrean ({{ count($queue) }})</h2></div>
        <div class="queue">
            @foreach ($queue as $i => [$name, $cat, $n])
                <a href="#" class="q-item {{ $i === 0 ? 'active' : '' }}">
                    <strong>{{ $name }}</strong>
                    <small>{{ $cat }} &middot; {{ $n }}/30 titik</small>
                    <progress class="bar" value="{{ $n }}" max="30"></progress>
                </a>
            @endforeach
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <div><h2>{{ $queue[0][0] }}</h2><p class="muted">{{ count($done) }}/30 titik lolos</p></div>
            <span class="pill warn">Sedang diperiksa</span>
        </div>
        <div class="check-groups">
            @foreach ($groups as $g => [$title, $items])
                <div>
                    <h3>{{ $title }}</h3>
                    @foreach ($items as $i => $item)
                        <label class="check">
                            <input type="checkbox" {{ in_array($g * 6 + $i + 1, $done) ? 'checked' : '' }}>{{ $item }}
                        </label>
                    @endforeach
                </div>
            @endforeach
        </div>
        <div class="decision">
            <button type="button" class="btn btn-danger">Tolak</button>
            <button type="button" class="btn">Perlu perbaikan</button>
            <button type="button" class="btn btn-primary">Tandai OLDI Checked</button>
        </div>
    </section>
</div>
@endsection