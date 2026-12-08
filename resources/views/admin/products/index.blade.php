@extends('layouts.admin')

@section('title', 'Produk')
@section('heading', 'Produk')

@section('actions')
    <a href="{{ route('admin.categories') }}" class="btn">Kategori</a>
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
        <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Tambah barang
    </a>
@endsection

@section('content')
<div id="admin-products-container">
    <p>Memuat produk...</p>
</div>
@endsection

@push('scripts')
<script>
// Admin Products — real list + create/edit/delete/status + filters + pagination.
(async function () {
    const container = document.getElementById('admin-products-container');
    const token = localStorage.getItem('oldigoldi_token');

    if (!token) {
        container.innerHTML = '<div class="card"><h2>Login diperlukan</h2><p>Silakan login untuk mengakses halaman admin.</p><a href="/login" class="btn btn-primary">Masuk</a></div>';
        return;
    }

    const editUrlBase = @json(url('/admin/produk'));
    const statuses = {
        draft: 'Draft',
        active: 'Aktif',
        sold_out: 'Stok habis',
        inactive: 'Tidak aktif',
    };
    const conditions = {
        like_new: 'Like new',
        good: 'Good',
        fair: 'Fair',
        for_parts: 'For parts',
    };

    let products = [];
    let categories = [];
    let currentPage = 1;
    let lastPage = 1;
    let total = 0;
    let currentSearch = '';
    let currentCategory = '';
    let currentCondition = '';
    let currentStatus = '';
    let currentInStock = false;
    let currentSort = 'created_at desc';

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character];
        });
    }

    function formatRp(value) {
        return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    }

    function responseMessage(response, fallback) {
        if (window.OG.responseMessage) return window.OG.responseMessage(response, fallback);
        return (response && response.data && response.data.message) || fallback;
    }

    function toast(message, type) {
        if (window.OG.dom && window.OG.dom.toast) window.OG.dom.toast(message, type || 'info');
    }

    function productImage(product) {
        const images = Array.isArray(product.images) ? product.images : [];
        const primary = images.find(image => image.is_primary) || images[0] || product.primary_image;
        return primary ? primary.image_url : '';
    }

    function renderFilters() {
        const categoryOptions = categories.map(function (category) {
            const selected = String(currentCategory) === String(category.category_id) ? ' selected' : '';
            return '<option value="' + escapeHtml(category.category_id) + '"' + selected + '>' + escapeHtml(category.category_name) + '</option>';
        }).join('');

        return `
            <div class="toolbar">
                <label class="search">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                    <input type="search" id="admin-product-search" placeholder="Cari barang, SKU, brand..." aria-label="Cari barang" value="${escapeHtml(currentSearch)}">
                </label>
                <label>Kategori
                    <select id="admin-product-category">
                        <option value="">Semua kategori</option>
                        ${categoryOptions}
                    </select>
                </label>
                <label>Kondisi
                    <select id="admin-product-condition">
                        <option value="">Semua kondisi</option>
                        ${Object.entries(conditions).map(([value, label]) => '<option value="' + value + '"' + (currentCondition === value ? ' selected' : '') + '>' + label + '</option>').join('')}
                    </select>
                </label>
                <label>Status
                    <select id="admin-product-status">
                        <option value="">Semua status</option>
                        ${Object.entries(statuses).map(([value, label]) => '<option value="' + value + '"' + (currentStatus === value ? ' selected' : '') + '>' + label + '</option>').join('')}
                    </select>
                </label>
                <label>Urutkan
                    <select id="admin-product-sort">
                        ${[
                            ['created_at desc', 'Terbaru'],
                            ['product_name asc', 'Nama A–Z'],
                            ['product_name desc', 'Nama Z–A'],
                            ['price asc', 'Harga terendah'],
                            ['price desc', 'Harga tertinggi'],
                            ['stock asc', 'Stok terendah'],
                            ['stock desc', 'Stok tertinggi'],
                        ].map(([value, label]) => '<option value="' + value + '"' + (currentSort === value ? ' selected' : '') + '>' + label + '</option>').join('')}
                    </select>
                </label>
                <label class="check"><input type="checkbox" id="admin-product-in-stock" ${currentInStock ? 'checked' : ''}> Ada stok</label>
            </div>`;
    }

    function renderProducts() {
        const body = products.length ? products.map(function (product) {
            const imageUrl = productImage(product);
            const status = product.product_status || 'draft';
            const stock = Number(product.stock || 0);
            const category = product.category ? product.category.category_name : '-';
            const id = Number(product.product_id);
            const stockClass = stock > 0 ? 'ok' : 'bad';
            const statusClass = status === 'active' ? 'ok' : status === 'draft' ? 'warn' : 'bad';

            return `
                <tr>
                    <td>
                        <div class="prod">
                            <div class="thumb">
                                ${imageUrl ?
                                    '<img src="' + escapeHtml(imageUrl) + '" alt="' + escapeHtml(product.product_name || '') + '" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">' :
                                    '<svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/></svg>'}
                            </div>
                            <div>
                                <strong>${escapeHtml(product.product_name || '-')}</strong>
                                <small>${escapeHtml(product.sku || '-')}${product.brand ? ' · ' + escapeHtml(product.brand) : ''}</small>
                            </div>
                        </div>
                    </td>
                    <td>${escapeHtml(category)}</td>
                    <td><span class="pill">${escapeHtml(conditions[product.condition_grade] || product.condition_grade || '-')}</span></td>
                    <td class="num">${formatRp(product.price)}</td>
                    <td class="num"><span class="pill ${stockClass}">${stock}</span></td>
                    <td><span class="pill ${statusClass}">${escapeHtml(statuses[status] || status)}</span></td>
                    <td>
                        <div class="row-actions">
                            <button type="button" class="btn icon-btn toggle-product-status" data-product-id="${id}" aria-label="Ubah status" title="${status === 'active' ? 'Nonaktifkan' : 'Aktifkan'}">
                                <svg viewBox="0 0 24 24" width="16" height="16"><path d="${status === 'active' ? 'M5 12h14' : 'M12 5v14M5 12h14'}"/></svg>
                            </button>
                            <a href="${escapeHtml(editUrlBase + '/' + id + '/edit')}" class="btn icon-btn" aria-label="Edit" title="Edit"><svg viewBox="0 0 24 24" width="16" height="16"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg></a>
                            <button type="button" class="btn btn-danger icon-btn delete-product" data-product-id="${id}" aria-label="Hapus" title="Hapus"><svg viewBox="0 0 24 24" width="16" height="16"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg></button>
                        </div>
                    </td>
                </tr>`;
        }).join('') : '<tr><td colspan="7" class="muted">Tidak ada produk sesuai filter.</td></tr>';

        return renderFilters() + `
            <section class="card">
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Barang</th><th>Kategori</th><th>Kondisi</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>${body}</tbody>
                    </table>
                </div>
            </section>
            <nav class="pagination" id="admin-product-pagination" aria-label="Pagination">
                <button type="button" class="btn" id="admin-product-prev" ${currentPage <= 1 ? 'disabled' : ''}>Sebelumnya</button>
                <span>Halaman ${currentPage} dari ${Math.max(1, lastPage)} · ${total} produk</span>
                <button type="button" class="btn" id="admin-product-next" ${currentPage >= lastPage ? 'disabled' : ''}>Berikutnya</button>
            </nav>`;
    }

    function render() {
        const activeElement = document.activeElement;
        const activeId = activeElement ? activeElement.id : '';
        const selectionStart = activeElement && activeElement.selectionStart != null ? activeElement.selectionStart : null;
        const selectionEnd = activeElement && activeElement.selectionEnd != null ? activeElement.selectionEnd : null;

        container.innerHTML = renderProducts();
        wireEvents();

        if (activeId) {
            const restored = document.getElementById(activeId);
            if (restored) {
                restored.focus();
                if (selectionStart != null && restored.setSelectionRange) restored.setSelectionRange(selectionStart, selectionEnd);
            }
        }
    }

    async function loadProducts() {
        const [sort, dir] = currentSort.split(' ');
        const params = {
            per_page: 25,
            page: currentPage,
            sort: sort || 'created_at',
            dir: dir || 'desc',
        };
        if (currentSearch) params.search = currentSearch;
        if (currentCategory) params.category_id = currentCategory;
        if (currentCondition) params.condition_grade = currentCondition;
        if (currentStatus) params.product_status = currentStatus;
        if (currentInStock) params.in_stock = 'true';

        try {
            const res = await window.OG.api.products(params);
            if (!res.ok || !res.data) throw new Error(responseMessage(res, 'Gagal memuat produk'));

            products = res.data.data || [];
            const meta = res.data.meta || {};
            total = Number(meta.total ?? products.length);
            lastPage = Number(meta.last_page ?? 1);
            currentPage = Number(meta.current_page ?? currentPage);
            render();
        } catch (e) {
            console.error('Admin products load error:', e);
            container.innerHTML = '<div class="card"><p>Gagal memuat daftar produk. Coba lagi nanti.</p></div>';
        }
    }

    async function loadCategories() {
        try {
            const res = await window.OG.api.categories();
            if (res.ok && res.data) categories = res.data.data || [];
        } catch (e) {
            categories = [];
        }
    }

    function reloadFromFirstPage() {
        currentPage = 1;
        loadProducts();
    }

    async function toggleProductStatus(productId, button) {
        if (button) button.disabled = true;
        try {
            const res = await window.OG.api.toggleProductStatus(productId);
            if (!res.ok) {
                toast(responseMessage(res, 'Gagal mengubah status'), 'error');
                if (button) button.disabled = false;
                return;
            }
            toast('Status produk diperbarui', 'success');
            await loadProducts();
        } catch (e) {
            toast('Gagal mengubah status', 'error');
            if (button) button.disabled = false;
        }
    }

    async function deleteProduct(productId, button) {
        if (!window.confirm('Hapus produk ini? Tindakan ini tidak dapat dibatalkan.')) return;
        if (button) button.disabled = true;

        try {
            const res = await window.OG.api.deleteProduct(productId);
            if (!res.ok) {
                toast(responseMessage(res, 'Gagal menghapus produk'), 'error');
                if (button) button.disabled = false;
                return;
            }
            toast('Produk dihapus', 'success');
            if (products.length === 1 && currentPage > 1) currentPage -= 1;
            await loadProducts();
        } catch (e) {
            toast('Gagal menghapus produk', 'error');
            if (button) button.disabled = false;
        }
    }

    function wireEvents() {
        const search = document.getElementById('admin-product-search');
        if (search) {
            search.addEventListener('input', function () {
                currentSearch = this.value.trim();
                reloadFromFirstPage();
            });
        }

        const category = document.getElementById('admin-product-category');
        if (category) category.addEventListener('change', function () { currentCategory = this.value; reloadFromFirstPage(); });

        const condition = document.getElementById('admin-product-condition');
        if (condition) condition.addEventListener('change', function () { currentCondition = this.value; reloadFromFirstPage(); });

        const status = document.getElementById('admin-product-status');
        if (status) status.addEventListener('change', function () { currentStatus = this.value; reloadFromFirstPage(); });

        const sort = document.getElementById('admin-product-sort');
        if (sort) sort.addEventListener('change', function () { currentSort = this.value; reloadFromFirstPage(); });

        const inStock = document.getElementById('admin-product-in-stock');
        if (inStock) inStock.addEventListener('change', function () { currentInStock = this.checked; reloadFromFirstPage(); });

        const prev = document.getElementById('admin-product-prev');
        if (prev) prev.addEventListener('click', function () { if (currentPage > 1) { currentPage -= 1; loadProducts(); } });

        const next = document.getElementById('admin-product-next');
        if (next) next.addEventListener('click', function () { if (currentPage < lastPage) { currentPage += 1; loadProducts(); } });

        document.querySelectorAll('.toggle-product-status').forEach(function (button) {
            button.addEventListener('click', function () { toggleProductStatus(this.dataset.productId, this); });
        });
        document.querySelectorAll('.delete-product').forEach(function (button) {
            button.addEventListener('click', function () { deleteProduct(this.dataset.productId, this); });
        });
    }

    await loadCategories();
    await loadProducts();
})();
</script>
@endpush
