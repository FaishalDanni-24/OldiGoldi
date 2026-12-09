@extends('layouts.admin')

@section('title', $productId ? 'Edit barang' : 'Tambah barang')
@section('heading', $productId ? 'Edit barang' : 'Tambah barang')

@section('actions')
    <a href="{{ route('admin.products') }}" class="btn">Batal</a>
    <button type="submit" form="admin-product-form" class="btn btn-primary" id="admin-product-save">Simpan barang</button>
@endsection

@section('content')
<form id="admin-product-form" class="form-grid" novalidate>
    <div class="stack">
        <section class="card">
            <div class="card-head"><h2>Informasi barang</h2></div>
            <div class="fields">
                <div class="field full"><label for="name">Nama barang <span aria-hidden="true">*</span></label><input id="name" name="product_name" type="text" maxlength="180" placeholder="Contoh: MacBook Pro M1" required></div>
                <div class="field"><label for="sku">SKU <span aria-hidden="true">*</span></label><input id="sku" name="sku" type="text" maxlength="60" placeholder="OG-001" required></div>
                <div class="field"><label for="cat">Kategori <span aria-hidden="true">*</span></label>
                    <select id="cat" name="category_id" required><option value="">Pilih kategori</option></select></div>
                <div class="field"><label for="brand">Brand</label><input id="brand" name="brand" type="text" maxlength="100"></div>
                <div class="field"><label for="model">Model</label><input id="model" name="model" type="text" maxlength="120"></div>
                <div class="field"><label for="cond">Kondisi / label <span aria-hidden="true">*</span></label>
                    <select id="cond" name="condition_grade" required>
                        <option value="like_new">Like new</option>
                        <option value="good">Good</option>
                        <option value="fair">Fair</option>
                        <option value="for_parts">For parts</option>
                    </select></div>
                <div class="field full"><label for="desc">Deskripsi</label><textarea id="desc" name="product_description" placeholder="Kondisi, kelengkapan, dan hasil pengecekan..."></textarea></div>
                <div class="field full"><label for="condition_notes">Catatan kondisi</label><textarea id="condition_notes" name="condition_notes" placeholder="Detail kerusakan / kelengkapan..."></textarea></div>
            </div>
        </section>
    </div>

    <div class="stack">
        <section class="card">
            <div class="card-head"><h2>Harga &amp; stok</h2></div>
            <div class="fields">
                <div class="field"><label for="price">Harga jual (Rp) <span aria-hidden="true">*</span></label><input id="price" name="price" type="number" min="0" step="1" placeholder="11499000" required></div>
                <div class="field"><label for="stock">Stok <span aria-hidden="true">*</span></label><input id="stock" name="stock" type="number" min="0" step="1" value="0" required></div>
                <div class="field full"><label for="product_status">Status produk</label>
                    <select id="product_status" name="product_status">
                        <option value="draft">Draft</option>
                        <option value="active">Aktif</option>
                        <option value="sold_out">Stok habis</option>
                        <option value="inactive">Tidak aktif</option>
                    </select></div>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Validasi</h2></div>
            <div class="card-body">
                <p class="muted">Field bertanda <span aria-hidden="true">*</span> wajib. `stock` adalah jumlah unit. `condition_grade`, `category_id`, `sku`, `price`, `product_name` diwajibkan backend.</p>
                <p class="error" id="admin-product-error" style="display:none;"></p>
                <p class="muted" id="admin-product-success" style="display:none;"></p>
            </div>
        </section>
    </div>
</form>

@if ($productId)
<section class="card" id="admin-product-images" style="margin-top:1rem;">
    <div class="card-head"><h2>Foto eksternal</h2></div>
    <div class="card-body">
        <p class="muted">Gunakan URL gambar eksternal (`http` / `https`). Tidak ada upload atau penyimpanan file. `is_primary`, `sort_order`, edit URL, hapus, dan atur foto utama.</p>
        <form id="add-product-image-form" class="fields" novalidate>
            <div class="field full"><label for="image_url">URL foto</label><input id="image_url" name="image_url" type="url" maxlength="1000" placeholder="https://..." required></div>
            <div class="field"><label for="image_sort_order">Urutan</label><input id="image_sort_order" name="sort_order" type="number" min="0" step="1" value="0"></div>
            <div class="field"><label class="check"><input id="image_is_primary" name="is_primary" type="checkbox"> Foto utama</label></div>
            <div class="field full"><button type="submit" class="btn btn-primary">Tambah foto</button></div>
            <p class="error" id="admin-image-error" style="display:none;"></p>
        </form>

        <div id="admin-product-image-list" style="margin-top:1rem;"></div>
    </div>
</section>
@endif
@endsection

@push('scripts')
<script>
(async function () {
    const productId = @json($productId);
    const form = document.getElementById('admin-product-form');
    const errorEl = document.getElementById('admin-product-error');
    const successEl = document.getElementById('admin-product-success');
    const submitBtn = document.getElementById('admin-product-save');
    const token = localStorage.getItem('oldigoldi_token');
    const isEditing = !!productId;

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character];
        });
    }

    function responseMessage(response, fallback) {
        if (window.OG.responseMessage) return window.OG.responseMessage(response, fallback);
        return (response && response.data && response.data.message) || fallback;
    }

    function showError(message) {
        if (errorEl) { errorEl.textContent = message; errorEl.style.display = 'block'; }
        if (successEl) successEl.style.display = 'none';
    }

    function showSuccess(message) {
        if (successEl) { successEl.textContent = message; successEl.style.display = 'block'; }
        if (errorEl) errorEl.style.display = 'none';
    }

    function setValue(id, value) {
        const field = document.getElementById(id);
        if (!field) return;
        field.value = value == null ? '' : String(value);
    }

    async function loadCategories(selectedCategoryId) {
        const select = document.getElementById('cat');
        try {
            const res = await window.OG.api.categories();
            const categories = res.ok && res.data ? (res.data.data || []) : [];
            select.innerHTML = '<option value="">Pilih kategori</option>' + categories.map(function (category) {
                const selected = String(selectedCategoryId || '') === String(category.category_id) ? ' selected' : '';
                return '<option value="' + escapeHtml(category.category_id) + '"' + selected + '>' + escapeHtml(category.category_name) + '</option>';
            }).join('');

            if (!categories.length) showError('Belum ada kategori. Tambahkan kategori terlebih dahulu.');
        } catch (e) {
            showError('Gagal memuat kategori.');
        }
    }

    async function fillProduct() {
        if (!isEditing) {
            await loadCategories('');
            return;
        }

        try {
            const res = await window.OG.api.product(productId);
            if (!res.ok || !res.data || !res.data.data) throw new Error(responseMessage(res, 'Produk tidak ditemukan'));
            const product = res.data.data;
            await loadCategories(product.category_id);

            setValue('name', product.product_name);
            setValue('sku', product.sku);
            setValue('brand', product.brand);
            setValue('model', product.model);
            setValue('cond', product.condition_grade || 'good');
            setValue('desc', product.product_description);
            setValue('condition_notes', product.condition_notes);
            setValue('price', product.price == null ? '' : Number(product.price));
            setValue('stock', product.stock == null ? 0 : Number(product.stock));
            setValue('product_status', product.product_status || 'draft');
        } catch (e) {
            showError(e.message || 'Gagal memuat produk.');
        }
    }

    function formPayload() {
        return {
            category_id: Number(form.elements.category_id.value),
            sku: form.elements.sku.value.trim(),
            product_name: form.elements.product_name.value.trim(),
            brand: form.elements.brand.value.trim() || null,
            model: form.elements.model.value.trim() || null,
            product_description: form.elements.product_description.value.trim() || null,
            condition_grade: form.elements.condition_grade.value,
            condition_notes: form.elements.condition_notes.value.trim() || null,
            price: Number(form.elements.price.value || 0),
            stock: Number.parseInt(form.elements.stock.value || '0', 10),
            product_status: form.elements.product_status.value,
        };
    }

    let productImages = [];

    function showImageError(message) {
        const imageError = document.getElementById('admin-image-error');
        if (imageError) { imageError.textContent = message; imageError.style.display = 'block'; }
    }

    function renderProductImages() {
        const imageList = document.getElementById('admin-product-image-list');
        if (!imageList) return;

        const orderedImages = (productImages || []).slice().sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0));
        if (!orderedImages.length) {
            imageList.innerHTML = '<p class="muted">Belum ada foto. Foto placeholder akan tampil di halaman customer.</p>';
            return;
        }

        imageList.innerHTML = `
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Preview</th><th>URL</th><th>Urutan</th><th>Utama</th><th>Aksi</th></tr></thead>
                    <tbody>
                        ${orderedImages.map(function (image) {
                            const imageId = Number(image.image_id);
                            return `
                                <tr data-image-id="${imageId}">
                                    <td><div class="thumb"><img src="${escapeHtml(image.image_url || '')}" alt="Pratinjau" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()"></div></td>
                                    <td><input class="image-edit-url" type="url" maxlength="1000" value="${escapeHtml(image.image_url || '')}" aria-label="Edit URL"></td>
                                    <td><input class="image-edit-order" type="number" min="0" step="1" value="${Number(image.sort_order || 0)}" aria-label="Urutan"></td>
                                    <td><input class="image-edit-primary" type="checkbox" ${image.is_primary ? 'checked' : ''} aria-label="Foto utama"></td>
                                    <td>
                                        <div class="row-actions">
                                            <button type="button" class="btn icon-btn save-product-image" data-image-id="${imageId}" aria-label="Simpan foto" title="Simpan">✓</button>
                                            <button type="button" class="btn icon-btn set-primary-image" data-image-id="${imageId}" aria-label="Jadikan foto utama" title="Jadikan foto utama">★</button>
                                            <button type="button" class="btn btn-danger icon-btn delete-product-image" data-image-id="${imageId}" aria-label="Hapus foto" title="Hapus"><svg viewBox="0 0 24 24" width="16" height="16"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg></button>
                                        </div>
                                    </td>
                                </tr>`;
                        }).join('')}
                    </tbody>
                </table>
            </div>`;

        imageList.querySelectorAll('.save-product-image').forEach(function (button) { button.addEventListener('click', function () { saveProductImage(this.dataset.imageId, this); }); });
        imageList.querySelectorAll('.set-primary-image').forEach(function (button) { button.addEventListener('click', function () { setPrimaryImage(this.dataset.imageId, this); }); });
        imageList.querySelectorAll('.delete-product-image').forEach(function (button) { button.addEventListener('click', function () { deleteProductImage(this.dataset.imageId, this); }); });
    }

    async function loadProductImages() {
        if (!isEditing || !window.OG.api.getProductImages) return;
        try {
            const res = await window.OG.api.getProductImages(productId);
            if (res.ok && res.data) productImages = res.data.data || [];
            renderProductImages();
        } catch (e) { showImageError('Gagal memuat foto.'); }
    }

    async function createProductImage() {
        const imageForm = document.getElementById('add-product-image-form');
        const imageError = document.getElementById('admin-image-error');
        if (!imageForm || !window.OG.api.createProductImage) return;
        if (imageError) imageError.style.display = 'none';
        if (!imageForm.reportValidity()) return;

        const imageUrl = document.getElementById('image_url').value.trim();
        if (!/^https?:\/\//i.test(imageUrl)) { showImageError('Gunakan URL http atau https.'); return; }

        try {
            const res = await window.OG.api.createProductImage(productId, {
                image_url: imageUrl,
                is_primary: document.getElementById('image_is_primary').checked,
                sort_order: Number.parseInt(document.getElementById('image_sort_order').value || '0', 10),
            });
            if (!res.ok) throw new Error(responseMessage(res, 'Gagal menambahkan foto'));
            imageForm.reset();
            document.getElementById('image_sort_order').value = 0;
            await loadProductImages();
        } catch (e) { showImageError(e.message || 'Gagal menambahkan foto'); }
    }

    async function saveProductImage(imageId, button) {
        const row = button.closest('[data-image-id]');
        if (!row) return;
        const imageUrl = row.querySelector('.image-edit-url').value.trim();
        if (!imageUrl) { showImageError('URL foto wajib diisi.'); return; }
        if (!/^https?:\/\//i.test(imageUrl)) { showImageError('Gunakan URL http atau https.'); return; }

        if (button) button.disabled = true;
        try {
            const res = await window.OG.api.updateProductImage(imageId, {
                image_url: imageUrl,
                sort_order: Number.parseInt(row.querySelector('.image-edit-order').value || '0', 10),
                is_primary: row.querySelector('.image-edit-primary').checked,
            });
            if (!res.ok) throw new Error(responseMessage(res, 'Gagal menyimpan foto'));
            await loadProductImages();
        } catch (e) { showImageError(e.message || 'Gagal menyimpan foto'); if (button) button.disabled = false; }
    }

    async function setPrimaryImage(imageId, button) {
        if (button) button.disabled = true;
        try {
            const res = await window.OG.api.updateProductImage(imageId, { is_primary: true });
            if (!res.ok) throw new Error(responseMessage(res, 'Gagal mengatur foto utama'));
            await loadProductImages();
        } catch (e) { showImageError(e.message || 'Gagal mengatur foto utama'); if (button) button.disabled = false; }
    }

    async function deleteProductImage(imageId, button) {
        if (!window.confirm('Hapus foto ini?')) return;
        if (button) button.disabled = true;
        try {
            const res = await window.OG.api.deleteProductImage(imageId);
            if (!res.ok) throw new Error(responseMessage(res, 'Gagal menghapus foto'));
            await loadProductImages();
        } catch (e) { showImageError(e.message || 'Gagal menghapus foto'); if (button) button.disabled = false; }
    }

    const addProductImageForm = document.getElementById('add-product-image-form');
    if (addProductImageForm) addProductImageForm.addEventListener('submit', async function (event) { event.preventDefault(); await createProductImage(); });

    if (!token) {
        form.innerHTML = '<div class="card"><h2>Login diperlukan</h2><p>Silakan login admin.</p><a href="/login" class="btn btn-primary">Masuk</a></div>';
        return;
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (errorEl) errorEl.style.display = 'none';
        if (successEl) successEl.style.display = 'none';
        if (!form.reportValidity()) return;

        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan...';

        try {
            const payload = formPayload();
            const response = isEditing
                ? await window.OG.api.updateProduct(productId, payload)
                : await window.OG.api.createProduct(payload);

            if (!response.ok) throw new Error(responseMessage(response, 'Gagal menyimpan produk'));

            showSuccess(isEditing ? 'Produk diperbarui.' : 'Produk ditambahkan.');
            window.location.href = '{{ route('admin.products') }}';
        } catch (e) {
            console.error('Admin product save error:', e);
            showError(e.message || 'Gagal menyimpan produk');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Simpan barang';
        }
    });

    await fillProduct();
    if (isEditing) await loadProductImages();
})();
</script>
@endpush
