@extends('layouts.admin')

@section('title', 'Pesanan')
@section('heading', 'Pesanan')

@section('content')
<div id="admin-orders-container">
    </div>
@endsection

@push('scripts')
<script>
// Admin Orders — fetch orders from API and display in table
(async function () {
    const container = document.getElementById('admin-orders-container');

    const token = localStorage.getItem('oldigoldi_token');
    if (!token) {
        container.innerHTML = '<div class="card"><h2>Login diperlukan</h2><p>Silakan login untuk mengakses halaman admin.</p><a href="/login" class="btn btn-primary">Masuk</a></div>';
        return;
    }

    try {
        const res = await window.OG.api.adminOrders({ per_page: 50 });
        if (!res.ok || !res.data) throw new Error('Failed to load orders');

        const orders = res.data.data || [];
        const statuses = ['Semua', 'Menunggu pembayaran', 'Diproses', 'Dikirim', 'Selesai'];

        container.innerHTML = `
            <div class="toolbar">
                <div class="chips">
                    ${statuses.map(function (s, i) {
                        return '<a href="#" class="chip' + (i === 0 ? ' active' : '') + '">' + s + '</a>';
                    }).join('')}
                </div>
                <label class="search">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                    <input type="search" placeholder="Cari ID atau pelanggan..." aria-label="Cari pesanan">
                </label>
            </div>

            <section class="card">
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>ID</th><th>Pelanggan</th><th>Barang</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                        ${orders.map(function (o) {
                            const items = o.items || [];
                            const itemName = items.length ? (items[0].product_name_snapshot || items[0].product_name) : '-';
                            const payment = o.payment || {};
                            return `
                            <tr>
                                <td class="num">#${o.order_number}</td>
                                <td>${o.customer ? o.customer.name : '-'}</td>
                                <td class="muted">${itemName}</td>
                                <td class="num">${window.OG.api.formatRp ? window.OG.api.formatRp(Number(o.total_amount || 0)) : 'Rp ' + o.total_amount}</td>
                                <td class="muted">${payment.payment_method || '-'}</td>
                                <td>
                                    <div class="field" style="min-width:190px">
                                        <select data-order-id="${o.order_id}" aria-label="Ubah status #${o.order_number}">
                                            <option value="pending_payment" ${o.order_status === 'pending_payment' ? 'selected' : ''}>Menunggu pembayaran</option>
                                            <option value="paid" ${o.order_status === 'paid' ? 'selected' : ''}>Dibayar</option>
                                            <option value="processing" ${o.order_status === 'processing' ? 'selected' : ''}>Diproses</option>
                                            <option value="shipped" ${o.order_status === 'shipped' ? 'selected' : ''}>Dikirim</option>
                                            <option value="delivered" ${o.order_status === 'delivered' ? 'selected' : ''}>Selesai</option>
                                            <option value="cancelled" ${o.order_status === 'cancelled' ? 'selected' : ''}>Dibatalkan</option>
                                        </select>
                                    </div>
                                </td>
                                <td><a href="#" class="btn">Detail</a></td>
                            </tr>`;
                        }).join('')}
                        </tbody>
                    </table>
                </div>
            </section>
        `;

        // Wire status change
        container.querySelectorAll('select[data-order-id]').forEach(function (select) {
            select.addEventListener('change', async function () {
                const orderId = this.dataset.orderId;
                const newStatus = this.value;

                try {
                    const res = await window.OG.api.patch('/orders/' + orderId + '/status', { status: newStatus });
                    if (res.ok) {
                        window.OG.dom.toast('Status pesanan diperbarui', 'success');
                    } else {
                        window.OG.dom.toast(res.data?.message || 'Gagal memperbarui status', 'error');
                        this.selectedIndex = 0;
                    }
                } catch (e) {
                    window.OG.dom.toast('Gagal memperbarui status', 'error');
                }
            });
        });

    } catch (e) {
        console.error('Admin orders load error:', e);
        container.innerHTML = '<div class="card"><p>Gagal memuat daftar pesanan. Coba lagi nanti.</p></div>';
    }
})();
</script>
@endpush