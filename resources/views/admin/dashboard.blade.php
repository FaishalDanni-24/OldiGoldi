@extends('layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('actions')
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
        <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Tambah barang
    </a>
@endsection

@section('content')
<div id="admin-dashboard-container">
    </div>
@endsection

@push('scripts')
<script>
// Admin Dashboard — fetch user profile + orders from API
(async function () {
    const container = document.getElementById('admin-dashboard-container');

    const token = localStorage.getItem('oldigoldi_token');
    if (!token) {
        container.innerHTML = '<div class="card"><h2>Login diperlukan</h2><p>Silakan login untuk mengakses halaman admin.</p><a href="/login" class="btn btn-primary">Masuk</a></div>';
        return;
    }

    try {
        const [meRes, ordersRes, statsRes] = await Promise.all([
            window.OG.api.me(),
            window.OG.api.adminOrders({ per_page: 10 }),
            window.OG.api.adminOrderStats(),
        ]);

        if (!meRes.ok || !meRes.data) throw new Error('Gagal memuat profil');
        const user = meRes.data.data;

        if (!user.role || user.role.role_id !== 1) {
            container.innerHTML = '<div class="card"><h2>Akses ditolak</h2><p>Halaman ini hanya untuk administrator.</p></div>';
            return;
        }

        const orders = (ordersRes.ok && ordersRes.data) ? (ordersRes.data.data || []) : [];
        const stats = (statsRes.ok && statsRes.data && statsRes.data.data) ? statsRes.data.data : {};

        const totalOrders = Number(stats.total_orders ?? orders.length);
        const pending = Number(stats.pending_payment ?? orders.filter(o => o.order_status === 'pending_payment').length);
        const processing = Number(stats.processing ?? orders.filter(o => o.order_status === 'processing' || o.order_status === 'paid').length);
        const delivered = Number(stats.delivered ?? orders.filter(o => o.order_status === 'delivered' || o.order_status === 'completed').length);
        const revenue = Number(stats.revenue ?? orders.reduce((sum, o) => sum + Number(o.total_amount || 0), 0));

        container.innerHTML = `
            <div class="stats">
                <article class="card stat"><small>Total pesanan</small><strong>${totalOrders}</strong><span>Semua status</span></article>
                <article class="card stat"><small>Menunggu pembayaran</small><strong>${pending}</strong><span>Perlu ditindaklanjuti</span></article>
                <article class="card stat"><small>Diproses / Dikirim</small><strong>${processing}</strong><span>Sedang diproses</span></article>
                <article class="card stat"><small>Pendapatan</small><strong>${window.OG.api.formatRp ? window.OG.api.formatRp(revenue) : 'Rp ' + revenue}</strong><span>Paid / processing / shipped / delivered / completed</span></article>
            </div>

            <div class="split">
                <section class="card">
                    <div class="card-head">
                        <h2>Pesanan terbaru</h2>
                        <a href="{{ route('admin.orders') }}" class="btn">Lihat semua</a>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>ID</th><th>Pelanggan</th><th>Barang</th><th>Total</th><th>Status</th></tr></thead>
                            <tbody>
                            ${orders.map(function (o) {
                                const items = o.items || [];
                                const itemName = items.length ? items[0].product_name_snapshot || items[0].product_name : '-';
                                return `
                                <tr>
                                    <td class="num">#${o.order_number}</td>
                                    <td>${o.customer ? o.customer.name : '-'}</td>
                                    <td class="muted">${itemName}</td>
                                    <td class="num">${window.OG.api.formatRp ? window.OG.api.formatRp(Number(o.total_amount || 0)) : 'Rp ' + o.total_amount}</td>
                                    <td><span class="pill ${o.order_status === 'delivered' || o.order_status === 'completed' ? 'ok' : o.order_status === 'pending_payment' ? 'warn' : 'info'}">${o.order_status.replace(/_/g, ' ')}</span></td>
                                </tr>`;
                            }).join('')}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <h2>Profil Admin</h2>
                    </div>
                    <div class="card-body">
                        <p><strong>Nama:</strong> ${user.name}</p>
                        <p><strong>Email:</strong> ${user.email}</p>
                        <p><strong>Role:</strong> ${user.role ? user.role.role_name : '-'}</p>
                        <p><strong>Status:</strong> ${user.account_status}</p>
                    </div>
                </section>
            </div>
        `;

    } catch (e) {
        console.error('Admin dashboard error:', e);
        container.innerHTML = '<div class="card"><p>Gagal memuat dashboard. Coba lagi nanti.</p></div>';
    }
})();
</script>
@endpush