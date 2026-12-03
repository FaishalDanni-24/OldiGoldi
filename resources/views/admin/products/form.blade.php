@extends('layouts.admin')

@section('title', 'Tambah barang')
@section('heading', 'Tambah barang')

@section('actions')
    <a href="{{ route('admin.products') }}" class="btn">Batal</a>
    <button type="button" class="btn btn-primary">Simpan barang</button>
@endsection

@section('content')
@php
    $categories = ['Smartphone', 'Laptop', 'Kamera', 'Audio', 'Komputer'];
    $conditions = ['Tanpa label', 'Grade A', 'Like new', 'Shutter rendah', 'Bestseller', 'Rare find', 'Refurbished'];
    $warranties = ['30 hari', '60 hari', '90 hari', 'Tanpa garansi'];
@endphp

<div class="form-grid">
    <div class="stack">
        <section class="card">
            <div class="card-head"><h2>Informasi barang</h2></div>
            <div class="fields">
                <div class="field full"><label for="name">Nama barang</label><input id="name" type="text" placeholder="Contoh: MacBook Pro M1"></div>
                <div class="field"><label for="cat">Kategori</label>
                    <select id="cat">@foreach ($categories as $c)<option>{{ $c }}</option>@endforeach</select></div>
                <div class="field"><label for="cond">Kondisi / label</label>
                    <select id="cond">@foreach ($conditions as $c)<option>{{ $c }}</option>@endforeach</select></div>
                <div class="field full"><label for="desc">Deskripsi</label><textarea id="desc" placeholder="Kondisi, kelengkapan, dan hasil pengecekan..."></textarea></div>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Harga &amp; stok</h2></div>
            <div class="fields">
                <div class="field"><label for="price">Harga jual (Rp)</label><input id="price" type="number" min="0" placeholder="11499000"></div>
                <div class="field"><label for="old">Harga sebelum diskon (Rp)</label><input id="old" type="number" min="0" placeholder="13999000"><small>Persentase diskon dihitung otomatis di sisi pengguna.</small></div>
                <div class="field full">
                    <div class="switch-row" style="padding:0">
                        <div><strong>Tersedia</strong><small>Matikan jika stok habis</small></div>
                        <label class="switch"><input type="checkbox" checked><span></span></label>
                    </div>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Foto (dari internet)</h2></div>
            <div class="fields">
                <div class="field full">
                    <label for="img1">URL foto utama</label>
                    <input id="img1" type="url" placeholder="https://contoh.com/foto.jpg" data-preview="#pv1">
                    <small>Tempel tautan gambar dari internet. Foto tidak disimpan di server, hanya tautannya.</small>
                </div>
                <div class="field"><label for="img2">URL foto 2</label><input id="img2" type="url" placeholder="https://..." data-preview="#pv2"></div>
                <div class="field"><label for="img3">URL foto 3</label><input id="img3" type="url" placeholder="https://..." data-preview="#pv3"></div>
            </div>
        </section>
    </div>

    <div class="stack">
        <section class="card">
            <div class="card-head"><h2>Pratinjau foto</h2></div>
            <div class="card-body">
                <div class="preview" id="pv1">Foto utama akan tampil di sini</div>
                <div class="preview-row"><div class="preview" id="pv2">Foto 2</div><div class="preview" id="pv3">Foto 3</div></div>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Layanan</h2></div>
            <div class="card-body">
                <div class="switch-row" style="padding-top:0">
                    <div><strong>OLDI Checked</strong><small>Sudah lulus 30 titik inspeksi</small></div>
                    <label class="switch"><input type="checkbox"><span></span></label>
                </div>
                <p class="muted" style="margin:14px 0 6px">Pilihan garansi untuk pembeli</p>
                @foreach ($warranties as $w)
                    <label class="check"><input type="checkbox" {{ $w !== 'Tanpa garansi' ? 'checked' : '' }}>{{ $w }}</label>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Pratinjau foto dari URL internet (hanya http/https)
document.querySelectorAll('[data-preview]').forEach(function (input) {
    var box = document.querySelector(input.dataset.preview);
    var empty = box.textContent;
    input.addEventListener('input', function () {
        var url = input.value.trim();
        box.textContent = empty;
        if (!/^https?:\/\//i.test(url)) return;
        var img = new Image();
        img.referrerPolicy = 'no-referrer';
        img.alt = 'Pratinjau foto';
        img.onload = function () { box.textContent = ''; box.appendChild(img); };
        img.onerror = function () { box.textContent = 'Foto tidak bisa dimuat'; };
        img.src = url;
    });
});
</script>
@endpush