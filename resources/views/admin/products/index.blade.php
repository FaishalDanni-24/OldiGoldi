@extends('layouts.admin')

@section('title', 'Produk')
@section('heading', 'Produk')

@section('actions')
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
        <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Tambah barang
    </a>
@endsection

@section('content')
<div id="admin-products-container">
    </div>
@endsection

@push('scripts')
<script>
// Admin Products — fetch products from API and display in table
(async function () {
    const container = document.getElementById('admin-products-container');

    const token = localStorage.getItem('oldigoldi_token');
    if (!token) {
        container.innerHTML = '<div class="card"><h2>Login diperlukan</h2><p>Silakan login untuk mengakses halaman admin.</p><a href="/login" class="btn btn-primary">Masuk</a></div>';
        return;
    }

    try {
        const res = await window.OG.api.products({ per_page: 50 });
        if (!res.ok || !res.data) throw new Error('Failed to load products');

        const products = res.data.data || [];

        container.innerHTML = `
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
                        <thead><tr><th>Barang</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                        ${products.map(function (p) {
                            const price = Number(p.price || 0);
                            const stock = Number(p.stock || 0);
                            const category = p.category ? p.category.category_name : '-';
                            const ready = p.product_status === 'active';
                            return `
                            <tr>
                                <td>
                                    <div class="prod">
                                        <div class="thumb">
                                            ${(p.images && p.images.find(i => i.is_primary)) ?
                                                '<img src="' + p.images.find(i => i.is_primary).image_url + '" alt="' + p.product_name + '" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">' :
                                                '<svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/></svg>'
                                            }
                                        </div>
                                        <div><strong>${p.product_name}</strong><small>${category}</small></div>
                                    </div>
                                </td>
                                <td><span class="pill">${p.condition_grade ? p.condition_grade.replace(/_/g, ' ') : '-'}</span></td>
                                <td class="num">${window.OG.api.formatRp ? window.OG.api.formatRp(price) : 'Rp ' + price}</td>
                                <td><span class="pill ${ready ? 'ok' : 'bad'}">${stock > 0 ? 'Tersedia' : 'Habis'}</span></td>
                                <td><span class="pill ${ready ? 'ok' : 'warn'}">${ready ? 'Aktif' : 'Tidak Aktif'}</span></td>
                                <td>
                                    <div class="row-actions">
                                        <a href="{{ route('admin.products.create') }}" class="btn icon-btn" aria-label="Edit"><svg viewBox="0 0 24 24" width="16" height="16"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg></a>
                                        <button type="button" class="btn btn-danger icon-btn" aria-label="Hapus"><svg viewBox="0 0 24 24" width="16" height="16"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg></button>
                                    </div>
                                </td>
                            </tr>`;
                        }).join('')}
                        </tbody>
                    </table>
                </div>
            </section>
        `;

    } catch (e) {
        console.error('Admin products load error:', e);
        container.innerHTML = '<div class="card"><p>Gagal memuat daftar produk. Coba lagi nanti.</p></div>';
    }
})();
</script>
@endpush