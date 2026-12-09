@extends('layouts.admin')

@section('title', 'Pengguna')
@section('heading', 'Pengguna & peran')

@section('content')
<div id="admin-users-container"><p>Memuat pengguna...</p></div>
@endsection

@push('scripts')
<script>
(async function () {
    const container = document.getElementById('admin-users-container');
    const token = localStorage.getItem('oldigoldi_token');
    if (!token) { container.innerHTML = '<div class="card"><h2>Login diperlukan</h2><a href="/login" class="btn btn-primary">Masuk</a></div>'; return; }

    const accountStatuses = { active: 'Aktif', pending_verification: 'Menunggu verifikasi', blocked: 'Diblokir' };
    let users = [];
    let roles = [];
    let currentUser = null;
    let currentSearch = '';
    let currentRole = '';
    let currentStatus = '';
    let currentPage = 1;
    let lastPage = 1;
    let total = 0;
    let actor = null;

    function escapeHtml(value) { return String(value == null ? '' : value).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[c]); }
    function formatDate(value) { if (!value) return '-'; const d = new Date(value); return Number.isNaN(d.getTime()) ? escapeHtml(value) : new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(d); }
    function responseMessage(response, fallback) { return window.OG.responseMessage ? window.OG.responseMessage(response, fallback) : (response?.data?.message || fallback); }
    function toast(message, type) { if (window.OG.dom?.toast) window.OG.dom.toast(message, type || 'info'); }
    function statusLabel(status) { return accountStatuses[status] || status || '-'; }
    function roleName(roleId) { const role = roles.find(r => Number(r.role_id) === Number(roleId)); return role ? role.role_name : '-'; }

    function renderFilters() {
        return `<div class="toolbar">
            <label class="search"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input type="search" id="admin-user-search" value="${escapeHtml(currentSearch)}" placeholder="Cari nama, email, telepon..."></label>
            <label>Peran<select id="admin-user-role"><option value="">Semua</option>${roles.map(role => '<option value="' + Number(role.role_id) + '"' + (String(currentRole) === String(role.role_id) ? ' selected' : '') + '>' + escapeHtml(role.role_name) + '</option>').join('')}</select></label>
            <label>Status<select id="admin-user-status"><option value="">Semua</option>${Object.entries(accountStatuses).map(([value, label]) => '<option value="' + value + '"' + (currentStatus === value ? ' selected' : '') + '>' + label + '</option>').join('')}</select></label>
        </div>`;
    }

    function renderUsers() {
        const body = users.length ? users.map(user => `<tr>
            <td><strong>${escapeHtml(user.name)}</strong><small>${escapeHtml(user.email)}</small></td>
            <td>${escapeHtml(user.phone_number || '-')}</td>
            <td><span class="pill">${escapeHtml(user.role_id === 1 || user.role?.role_id === 1 ? 'admin' : user.role?.role_name || roleName(user.role_id))}</span><small>role_id ${Number(user.role_id)}</small></td>
            <td><span class="pill ${user.account_status === 'active' ? 'ok' : user.account_status === 'blocked' ? 'bad' : 'warn'}">${escapeHtml(statusLabel(user.account_status))}</span></td>
            <td>${formatDate(user.created_at)}</td>
            <td><div class="row-actions"><button type="button" class="btn view-user" data-user-id="${Number(user.user_id)}">Detail</button></div></td>
        </tr>`).join('') : '<tr><td colspan="6" class="muted">Tidak ada pengguna sesuai filter.</td></tr>';

        return renderFilters() + `<section class="card"><div class="table-wrap"><table><thead><tr><th>Pengguna</th><th>Telepon</th><th>Peran</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead><tbody>${body}</tbody></table></div></section>
            <nav class="pagination" id="admin-user-pagination"><button type="button" class="btn" id="admin-user-prev" ${currentPage <= 1 ? 'disabled' : ''}>Sebelumnya</button><span>Halaman ${currentPage} dari ${Math.max(1, lastPage)} · ${total} pengguna</span><button type="button" class="btn" id="admin-user-next" ${currentPage >= lastPage ? 'disabled' : ''}>Berikutnya</button></nav>
            <section class="card" id="admin-user-detail" style="margin-top:1rem;"></section>`;
    }

    function render() {
        const active = document.activeElement; const activeId = active?.id || ''; const start = active?.selectionStart ?? null; const end = active?.selectionEnd ?? null;
        container.innerHTML = renderUsers(); wireEvents();
        if (activeId) { const restored = document.getElementById(activeId); restored?.focus(); if (start != null && restored?.setSelectionRange) restored.setSelectionRange(start, end); }
        renderDetail();
    }

    function renderDetail() {
        const detail = document.getElementById('admin-user-detail'); if (!detail) return;
        if (!currentUser) { detail.innerHTML = '<div class="card-body muted">Pilih <strong>Detail</strong> untuk melihat pengguna.</div>'; return; }

        const user = currentUser;
        const actorId = Number(actor?.user_id || 0); const isSelf = actorId === Number(user.user_id); const isAdminTarget = Number(user.role_id) === 1; const isActorAdmin = Number(actor?.role_id) === 1;
        const canAssignRoles = isActorAdmin;
        detail.innerHTML = `<div class="card-head"><h2>Detail pengguna</h2></div><div class="card-body">
            <p><strong>ID:</strong> ${Number(user.user_id)}</p><p><strong>Nama:</strong> ${escapeHtml(user.name)}</p><p><strong>Email:</strong> ${escapeHtml(user.email)}</p><p><strong>Telepon:</strong> ${escapeHtml(user.phone_number || '-')}</p><p><strong>role_id:</strong> ${Number(user.role_id)} · <strong>Peran:</strong> ${escapeHtml(user.role?.role_name || roleName(user.role_id))}</p><p><strong>account_status:</strong> ${escapeHtml(user.account_status)}</p><p><strong>Email verified:</strong> ${formatDate(user.email_verified_at)}</p><p><strong>Dibuat:</strong> ${formatDate(user.created_at)}</p><p><strong>Diperbarui:</strong> ${formatDate(user.updated_at)}</p>
            <div class="fields" style="margin-top:1rem;">
                <div class="field"><label for="admin-user-account-status">Ubah account_status</label><select id="admin-user-account-status">${Object.entries(accountStatuses).map(([value, text]) => '<option value="' + value + '"' + (user.account_status === value ? ' selected' : '') + '>' + text + '</option>').join('')}</select></div>
                <div class="field"><button type="button" class="btn" id="admin-user-save-status">Simpan status</button></div>
                ${canAssignRoles ? `<div class="field"><label for="admin-user-role-id">Ubah role_id</label><select id="admin-user-role-id">${roles.map(role => '<option value="' + Number(role.role_id) + '"' + (Number(user.role_id) === Number(role.role_id) ? ' selected' : '') + '>' + escapeHtml(role.role_name) + ' (role_id=' + Number(role.role_id) + ')</option>').join('')}</select></div><div class="field"><button type="button" class="btn" id="admin-user-save-role">Simpan peran</button></div>` : ''}
            </div>
            <p class="muted">Proteksi: self-disable dan self-demotion ditolak; last admin tidak dapat dilepas; hanya admin dapat memberi role; <code>role_id=1</code> hanya untuk admin; <code>role_id=1</code> tidak dapat di-escalate oleh non-admin.</p>
            <p class="error" id="admin-user-detail-error" style="display:none;"></p>
            ${isSelf ? '<p class="muted">Ini akun Anda. Pengaturan profil Anda sendiri tersedia di Settings (`PATCH /me`), terpisah dari pengaturan toko.</p>' : ''}
            ${isAdminTarget ? '<p class="muted">Target admin <code>role_id=1</code>.</p>' : ''}
        </div>`;

        document.getElementById('admin-user-save-status')?.addEventListener('click', saveStatus);
        document.getElementById('admin-user-save-role')?.addEventListener('click', saveRole);
    }

    function showDetailError(message) { const el = document.getElementById('admin-user-detail-error'); if (el) { el.textContent = message; el.style.display = 'block'; } }

    async function loadUsers() {
        const params = { per_page: 25, page: currentPage };
        if (currentSearch) params.search = currentSearch;
        if (currentRole) params.role_id = currentRole;
        if (currentStatus) params.account_status = currentStatus;
        try {
            const res = await window.OG.api.adminUsers(params); if (!res.ok || !res.data) throw new Error(responseMessage(res, 'Gagal memuat pengguna'));
            users = res.data.data || []; const meta = res.data.meta || {}; total = Number(meta.total ?? users.length); lastPage = Number(meta.last_page ?? 1); currentPage = Number(meta.current_page ?? currentPage); render();
        } catch (e) { container.innerHTML = '<div class="card"><p>Gagal memuat pengguna. Coba lagi nanti.</p></div>'; }
    }

    async function loadRoles() { try { const res = await window.OG.api.roles(); if (res.ok && res.data) roles = res.data.data || []; } catch (e) { roles = []; } }
    async function loadActor() { try { const res = await window.OG.api.me(); if (res.ok && res.data) actor = res.data.data; } catch (e) { actor = null; } }

    async function viewUser(userId) { try { const res = await window.OG.api.adminUser(userId); if (!res.ok || !res.data) throw new Error(responseMessage(res, 'Pengguna tidak ditemukan')); currentUser = res.data.data; renderDetail(); } catch (e) { toast(e.message || 'Gagal memuat detail', 'error'); } }

    async function saveStatus() {
        if (!currentUser) return;
        const select = document.getElementById('admin-user-account-status');
        const previousStatus = currentUser.account_status;
        const status = select.value;
        try { const res = await window.OG.api.updateUserStatus(currentUser.user_id, status); if (!res.ok) throw new Error(responseMessage(res, 'Gagal mengubah status')); currentUser = res.data.data; toast('Status pengguna diperbarui', 'success'); await loadUsers(); await viewUser(currentUser.user_id); } catch (e) { if (select.isConnected) select.value = previousStatus; showDetailError(e.message || 'Gagal mengubah status'); }
    }

    async function saveRole() {
        if (!currentUser) return;
        const select = document.getElementById('admin-user-role-id');
        const previousRoleId = Number(currentUser.role_id);
        const roleId = Number(select.value);
        try { const res = await window.OG.api.updateUserRole(currentUser.user_id, roleId); if (!res.ok) throw new Error(responseMessage(res, 'Gagal mengubah peran')); currentUser = res.data.data; toast('Peran pengguna diperbarui', 'success'); await loadUsers(); await viewUser(currentUser.user_id); } catch (e) { if (select.isConnected) select.value = String(previousRoleId); showDetailError(e.message || 'Gagal mengubah peran'); }
    }

    function reloadFromFirstPage() { currentPage = 1; loadUsers(); }
    function wireEvents() {
        document.getElementById('admin-user-search')?.addEventListener('input', function () { currentSearch = this.value.trim(); reloadFromFirstPage(); });
        document.getElementById('admin-user-role')?.addEventListener('change', function () { currentRole = this.value; reloadFromFirstPage(); });
        document.getElementById('admin-user-status')?.addEventListener('change', function () { currentStatus = this.value; reloadFromFirstPage(); });
        document.getElementById('admin-user-prev')?.addEventListener('click', function () { if (currentPage > 1) { currentPage -= 1; loadUsers(); } });
        document.getElementById('admin-user-next')?.addEventListener('click', function () { if (currentPage < lastPage) { currentPage += 1; loadUsers(); } });
        document.querySelectorAll('.view-user').forEach(button => button.addEventListener('click', function () { viewUser(this.dataset.userId); }));
    }

    await loadActor(); await loadRoles(); await loadUsers();
})();
</script>
@endpush
