@extends('layouts.app')

@section('title', 'Explore | OLDI.')
@section('search', '1')

@section('subnav')
<div class="subnav" id="explore-subnav">
</div>
@endsection

@section('content')
<section class="explore-hero">
    <div class="explore-hero-text">
        <span class="pill-outline">Pilihan terbaru</span>
        <h1>Upgrade teknologimu, bukan pengeluaranmu.</h1>
        <p>Perangkat pilihan yang sudah diperiksa, dibersihkan, dan siap menemani aktivitasmu.</p>
        <a href="#" class="btn btn-white">Lihat koleksi
            <svg viewBox="0 0 24 24" width="16" height="16"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
    </div>
</section>

<section class="explore">
    <div class="toolbar">
        <p>Menampilkan <strong id="explore-category-label">semua kategori</strong></p>
        <div class="toolbar-right">
            <span id="explore-product-count">0 produk</span>
            <select id="explore-sort" aria-label="Urutkan produk">
                <option value="created_at desc">Terbaru</option>
                <option value="price asc">Harga terendah</option>
                <option value="price desc">Harga tertinggi</option>
                <option value="created_at desc">Featured</option>
            </select>
        </div>
    </div>

    <div class="product-grid" id="explore-product-grid">
    </div>
</section>
@endsection

@push('scripts')
<script>
// Explore page — fetch categories + products from API, support category filter + sort
(async function () {
    const subnav = document.getElementById('explore-subnav');
    const grid = document.getElementById('explore-product-grid');
    const countEl = document.getElementById('explore-product-count');
    const labelEl = document.getElementById('explore-category-label');
    const sortSelect = document.getElementById('explore-sort');

    let currentCategoryId = null;
    let allCategories = [];

    // Render product card HTML (mirrors product-card.blade.php structure)
    function renderProductCard(p) {
        const category = p.category ? p.category.category_name : 'Elektronik';
        const price = Number(p.price || 0);
        const stock = Number(p.stock || 0);
        const ready = stock > 0;
        const badge = p.condition_grade ? p.condition_grade.replace(/_/g, ' ') : '';

        const article = document.createElement('article');
        article.className = 'product-card';
        article.innerHTML = `
            <div class="product-photo">
                ${badge ? '<span class="badge">' + badge + '</span>' : ''}
                <button type="button" class="heart" aria-label="Simpan ke favorit">
                    <svg viewBox="0 0 24 24" width="18" height="18"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/></svg>
                </button>
                <a href="{{ url('/detail') }}/" + ${p.product_id} class="add-cart" ${ready ? '' : 'disabled'}>
                    ${ready ? 'Lihat detail' : 'Tidak tersedia'}
                </a>
            </div>
            <div class="product-body">
                <div class="product-meta">
                    <span class="cat">${category}</span>
                </div>
                <h3><a href="{{ url('/detail') }}/" + ${p.product_id}>${p.product_name}</a></h3>
                <div class="price-row">
                    <span class="price">${window.OG.api.formatRp ? window.OG.api.formatRp(price) : 'Rp ' + price}</span>
                </div>
                <span class="status ${ready ? 'ok' : 'no'}">${ready ? 'Tersedia' : 'Tidak tersedia'}</span>
            </div>
        `;
        return article;
    }

    async function loadProducts() {
        const params = { per_page: 24, in_stock: 'true' };
        if (currentCategoryId) params.category_id = currentCategoryId;
        if (sortSelect) {
            const sortVal = sortSelect.value;
            if (sortVal === 'price asc') { params.sort = 'price'; params.dir = 'asc'; }
            else if (sortVal === 'price desc') { params.sort = 'price'; params.dir = 'desc'; }
            else { params.sort = 'created_at'; params.dir = 'desc'; }
        }

        try {
            const res = await window.OG.api.products(params);
            if (!res.ok || !res.data) throw new Error('Failed to load products');

            const products = res.data.data || [];
            const total = res.data.meta ? res.data.meta.total : products.length;

            grid.innerHTML = '';
            countEl.textContent = total + ' produk';

            products.forEach(function (p) {
                grid.appendChild(renderProductCard(p));
            });
        } catch (e) {
            console.error('Explore products load error:', e);
            grid.innerHTML = '<p>Gagal memuat produk. Coba lagi nanti.</p>';
        }
    }

    async function loadCategories() {
        try {
            const res = await window.OG.api.categories({ active_only: 'true' });
            if (!res.ok || !res.data) throw new Error('Failed to load categories');

            allCategories = res.data.data || [];

            subnav.innerHTML = '';
            // "Semua" chip
            const allChip = document.createElement('a');
            allChip.href = '#';
            allChip.className = 'chip active';
            allChip.textContent = 'Semua';
            allChip.addEventListener('click', function (e) {
                e.preventDefault();
                currentCategoryId = null;
                labelEl.textContent = 'semua kategori';
                document.querySelectorAll('#explore-subnav .chip').forEach(c => c.classList.remove('active'));
                allChip.classList.add('active');
                loadProducts();
            });
            subnav.appendChild(allChip);

            allCategories.forEach(function (cat) {
                const chip = document.createElement('a');
                chip.href = '#';
                chip.className = 'chip';
                chip.textContent = cat.category_name;
                chip.dataset.categoryId = cat.category_id;
                chip.addEventListener('click', function (e) {
                    e.preventDefault();
                    currentCategoryId = cat.category_id;
                    labelEl.textContent = cat.category_name;
                    document.querySelectorAll('#explore-subnav .chip').forEach(c => c.classList.remove('active'));
                    chip.classList.add('active');
                    loadProducts();
                });
                subnav.appendChild(chip);
            });
        } catch (e) {
            console.error('Explore categories load error:', e);
            subnav.innerHTML = '<a href="#" class="chip active">Semua</a>';
        }
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', loadProducts);
    }

    loadCategories();
    loadProducts();
})();
</script>
@endpush