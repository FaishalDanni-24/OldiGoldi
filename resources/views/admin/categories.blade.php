@extends('layouts.admin')

@section('title', 'Kategori')
@section('heading', 'Kategori produk')

@section('actions')
    <a href="{{ route('admin.products') }}" class="btn">Kembali ke produk</a>
@endsection

@section('content')
<div class="form-grid">
    <div class="stack">
        <section class="card">
            <div class="card-head"><h2 id="admin-category-form-heading">Tambah kategori</h2></div>
            <form id="admin-category-form" class="fields" novalidate>
                <div class="field full"><label for="category_name">Nama kategori <span aria-hidden="true">*</span></label><input id="category_name" name="category_name" type="text" maxlength="100" required></div>
                <div class="field full"><label for="slug">Slug</label><input id="slug" name="slug" type="text" maxlength="120" placeholder="Otomatis jika kosong"></div>
                <div class="field full"><label for="category_description">Deskripsi</label><textarea id="category_description" name="description"></textarea></div>
                <div class="field full">
                    <label class="check"><input id="category_is_active" name="is_active" type="checkbox" checked> Kategori aktif</label>
                </div>
                <p class="error" id="admin-category-error" style="display:none;"></p>
                <p class="muted" id="admin-category-success" style="display:none;"></p>
                <div class="row-actions">
                    <button type="submit" class="btn btn-primary" id="admin-category-save">Simpan kategori</button>
                    <button type="button" class="btn" id="admin-category-cancel" hidden>Batal edit</button>
                </div>
            </form>
        </section>
    </div>

    <div class="stack">
        <section class="card">
            <div class="card-head"><h2>Daftar kategori</h2></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Nama</th><th>Slug</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody id="admin-category-list"><tr><td colspan="4" class="muted">Memuat kategori...</td></tr></tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
(async function () {
    const form = document.getElementById('admin-category-form');
    const list = document.getElementById('admin-category-list');
    const errorEl = document.getElementById('admin-category-error');
    const successEl = document.getElementById('admin-category-success');
    const saveBtn = document.getElementById('admin-category-save');
    const cancelBtn = document.getElementById('admin-category-cancel');
    const heading = document.getElementById('admin-category-form-heading');
    const token = localStorage.getItem('oldigoldi_token');
    let categories = [];
    let editingCategoryId = null;

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character];
        });
    }

    function responseMessage(response, fallback) {
        if (window.OG.responseMessage) return window.OG.responseMessage(response, fallback);
        return (response && response.data && response.data.message) || fallback;
    }

    function toast(message, type) {
        if (window.OG.dom && window.OG.dom.toast) window.OG.dom.toast(message, type || 'info');
    }

    function showError(message) {
        errorEl.textContent = message;
        errorEl.style.display = 'block';
        successEl.style.display = 'none';
    }

    function showSuccess(message) {
        successEl.textContent = message;
        successEl.style.display = 'block';
        errorEl.style.display = 'none';
    }

    function renderCategories() {
        if (!categories.length) {
            list.innerHTML = '<tr><td colspan="4" class="muted">Belum ada kategori.</td></tr>';
            return;
        }

        list.innerHTML = categories.map(function (category) {
            const id = Number(category.category_id);
            return `
                <tr data-category-id="${id}">
                    <td><strong>${escapeHtml(category.category_name)}</strong><small>${escapeHtml(category.description || '')}</small></td>
                    <td>${escapeHtml(category.slug || '-')}</td>
                    <td><span class="pill ${category.is_active ? 'ok' : 'bad'}">${category.is_active ? 'Aktif' : 'Tidak aktif'}</span></td>
                    <td>
                        <div class="row-actions">
                            <button type="button" class="btn icon-btn edit-category" data-category-id="${id}" aria-label="Edit" title="Edit"><svg viewBox="0 0 24 24" width="16" height="16"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg></button>
                            <button type="button" class="btn icon-btn toggle-category-status" data-category-id="${id}" aria-label="Ubah status" title="${category.is_active ? 'Nonaktifkan' : 'Aktifkan'}"><svg viewBox="0 0 24 24" width="16" height="16"><path d="${category.is_active ? 'M5 12h14' : 'M12 5v14M5 12h14'}"/></svg></button>
                            <button type="button" class="btn btn-danger icon-btn delete-category" data-category-id="${id}" aria-label="Hapus" title="Hapus"><svg viewBox="0 0 24 24" width="16" height="16"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg></button>
                        </div>
                    </td>
                </tr>`;
        }).join('');

        list.querySelectorAll('.edit-category').forEach(function (button) { button.addEventListener('click', function () { startEdit(this.dataset.categoryId); }); });
        list.querySelectorAll('.toggle-category-status').forEach(function (button) { button.addEventListener('click', function () { toggleCategory(this.dataset.categoryId, this); }); });
        list.querySelectorAll('.delete-category').forEach(function (button) { button.addEventListener('click', function () { deleteCategory(this.dataset.categoryId, this); }); });
    }

    async function loadCategories() {
        try {
            const res = await window.OG.api.categories();
            if (!res.ok || !res.data) throw new Error(responseMessage(res, 'Gagal memuat kategori'));
            categories = res.data.data || [];
            renderCategories();
        } catch (e) {
            list.innerHTML = '<tr><td colspan="4" class="muted">Gagal memuat kategori.</td></tr>';
            showError(e.message || 'Gagal memuat kategori');
        }
    }

    function resetForm() {
        editingCategoryId = null;
        form.reset();
        document.getElementById('category_is_active').checked = true;
        heading.textContent = 'Tambah kategori';
        saveBtn.textContent = 'Simpan kategori';
        cancelBtn.hidden = true;
    }

    function startEdit(categoryId) {
        const category = categories.find(c => String(c.category_id) === String(categoryId));
        if (!category) return;
        editingCategoryId = Number(categoryId);
        document.getElementById('category_name').value = category.category_name || '';
        document.getElementById('slug').value = category.slug || '';
        document.getElementById('category_description').value = category.description || '';
        document.getElementById('category_is_active').checked = !!category.is_active;
        heading.textContent = 'Edit kategori';
        saveBtn.textContent = 'Perbarui kategori';
        cancelBtn.hidden = false;
        errorEl.style.display = 'none';
        successEl.style.display = 'none';
    }

    async function toggleCategory(categoryId, button) {
        const category = categories.find(c => String(c.category_id) === String(categoryId));
        if (!category) return;
        if (button) button.disabled = true;
        try {
            const res = await window.OG.api.updateCategory(categoryId, { is_active: !category.is_active });
            if (!res.ok) { showError(responseMessage(res, 'Gagal mengubah status')); if (button) button.disabled = false; return; }
            showSuccess('Status kategori diperbarui.');
            await loadCategories();
        } catch (e) { showError('Gagal mengubah status'); if (button) button.disabled = false; }
    }

    async function deleteCategory(categoryId, button) {
        if (!window.confirm('Hapus kategori ini? Kategori yang masih dipakai produk tidak dapat dihapus.')) return;
        if (button) button.disabled = true;
        try {
            const res = await window.OG.api.deleteCategory(categoryId);
            if (!res.ok) { showError(responseMessage(res, 'Gagal menghapus kategori')); if (button) button.disabled = false; return; }
            if (String(editingCategoryId || '') === String(categoryId)) resetForm();
            showSuccess('Kategori dihapus.');
            await loadCategories();
        } catch (e) { showError('Gagal menghapus kategori'); if (button) button.disabled = false; }
    }

    if (!token) {
        form.innerHTML = '<h2>Login diperlukan</h2><p>Silakan login admin.</p><a href="/login" class="btn btn-primary">Masuk</a>';
        list.innerHTML = '';
        return;
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        errorEl.style.display = 'none';
        successEl.style.display = 'none';
        if (!form.reportValidity()) return;

        const payload = {
            category_name: document.getElementById('category_name').value.trim(),
            slug: document.getElementById('slug').value.trim() || null,
            description: document.getElementById('category_description').value.trim() || null,
            is_active: document.getElementById('category_is_active').checked,
        };

        saveBtn.disabled = true;
        try {
            const response = editingCategoryId
                ? await window.OG.api.updateCategory(editingCategoryId, payload)
                : await window.OG.api.createCategory(payload);
            if (!response.ok) throw new Error(responseMessage(response, 'Gagal menyimpan kategori'));
            showSuccess(editingCategoryId ? 'Kategori diperbarui.' : 'Kategori ditambahkan.');
            resetForm();
            await loadCategories();
        } catch (e) {
            showError(e.message || 'Gagal menyimpan kategori');
        } finally {
            saveBtn.disabled = false;
        }
    });

    cancelBtn.addEventListener('click', resetForm);
    await loadCategories();
})();
</script>
@endpush
