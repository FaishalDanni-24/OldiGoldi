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
        <a href="#explore-product-grid" class="btn btn-white">Lihat koleksi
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
                <option value="price asc">Harga terendah</option>
                <option value="price desc">Harga tertinggi</option>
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
    let currentSearch = '';
    let allCategories = [];

    // Render product card HTML (mirrors product-card.blade.php structure)
    function renderProductCard(p) {
        const category = p.category ? p.category.category_name : 'Elektronik';
        const price = Number(p.price || 0);
        const stock = Number(p.stock || 0);
        const ready = stock > 0 && p.product_status === 'active';
        const badge = p.condition_grade ? p.condition_grade.replace(/_/g, ' ') : '';
        const oldPrice = Number(p.old_price || 0);
        const discount = oldPrice > price ? Math.round((1 - price / oldPrice) * 100) : 0;

        const images = Array.isArray(p.images) ? p.images : [];
        const primary = images.find(img => img.is_primary) || images[0] || p.primary_image;
        const imageUrl = primary ? primary.image_url : '';

        const article = document.createElement('article');
        article.className = 'product-card';
        article.innerHTML = `
            <div class="product-photo">
                ${imageUrl ? `<img src="${imageUrl}" alt="${p.product_name}" style="width:100%;height:100%;object-fit:cover;">` : `<svg class="product-photo-placeholder" viewBox="0 0 24 24" width="36" height="36" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/><circle cx="8" cy="9" r="1.5"/><path d="m5 14 4-3 4 3 2-2 4 3"/></svg>`}
                <a href="{{ url('/detail') }}/${p.product_id}" class="add-cart" ${ready ? '' : 'disabled'}>
                    ${ready ? 'Lihat detail' : 'Tidak tersedia'}
                </a>
            </div>
            <div class="product-body">
                <div class="product-meta">
                    <span class="cat">${category}</span>
                </div>
                <h3><a href="{{ url('/detail') }}/${p.product_id}">${p.product_name}</a></h3>
                <div class="price-row">
                    <span class="price">${window.OG.api.formatRp ? window.OG.api.formatRp(price) : 'Rp ' + price}</span>
                    ${discount > 0 ? '<span class="price-old">Rp ' + oldPrice.toLocaleString('id-ID') + '</span><span class="discount">-' + discount + '%</span>' : ''}
                </div>
                <span class="status ${ready ? 'ok' : 'no'}">${ready ? 'Tersedia' : 'Tidak tersedia'}</span>
            </div>
        `;
        return article;
    }

    async function loadProducts() {
        const params = { per_page: 24, in_stock: 'true', product_status: 'active' };
        if (currentCategoryId) params.category_id = currentCategoryId;
        if (currentSearch) params.search = currentSearch;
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

    const searchInput = document.getElementById('explore-search');
    if (searchInput) {
        const query = new URLSearchParams(window.location.search);
        currentSearch = (query.get('search') || '').trim();
        searchInput.value = currentSearch;
        searchInput.addEventListener('input', function () {
            currentSearch = this.value.trim();
            loadProducts();
        });
    }

    loadCategories();
    loadProducts();
})();
</script>
@endpush