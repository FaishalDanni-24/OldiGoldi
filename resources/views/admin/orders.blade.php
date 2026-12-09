@extends('layouts.admin')

@section('title', 'Pesanan')
@section('heading', 'Pesanan')

@section('content')
<div id="admin-orders-container">
    <p>Memuat pesanan...</p>
</div>
@endsection

@push('scripts')
<script>
// Admin Orders — all users + filters + pagination + accurate payment/shipment + detail links.
(async function () {
    const container = document.getElementById('admin-orders-container');
    const token = localStorage.getItem('oldigoldi_token');
    const detailUrlBase = @json(url('/admin/pesanan'));

    if (!token) {
        container.innerHTML = '<div class="card"><h2>Login diperlukan</h2><p>Silakan login untuk mengakses halaman admin.</p><a href="/login" class="btn btn-primary">Masuk</a></div>';
        return;
    }

    const orderStatuses = {
        pending_payment: 'Menunggu pembayaran',
        paid: 'Dibayar',
        processing: 'Diproses',
        shipped: 'Dikirim',
        delivered: 'Pesanan tiba',
        completed: 'Selesai',
        cancelled: 'Dibatalkan',
        refunded: 'Dikembalikan',
    };
    const paymentStatuses = {
        pending: 'Menunggu',
        paid: 'Dibayar',
        failed: 'Gagal',
        expired: 'Kedaluwarsa',
        cancelled: 'Dibatalkan',
        refunded: 'Dikembalikan',
    };
    const shipmentStatuses = {
        pending: 'Pending',
        label_created: 'Label dibuat',
        picked_up: 'Dijemput',
        in_transit: 'Dalam perjalanan',
        out_for_delivery: 'Diantar',
        delivered: 'Terkirim',
        failed: 'Gagal',
        returned: 'Dikembalikan',
        cancelled: 'Dibatalkan',
        unknown: 'Tidak diketahui',
    };

    let orders = [];
    let currentSearch = '';
    let currentOrderStatus = '';
    let currentPaymentStatus = '';
    let currentShipmentStatus = '';
    let currentPage = 1;
    let lastPage = 1;
    let total = 0;

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character];
        });
    }

    function formatRp(value) { return 'Rp ' + Number(value || 0).toLocaleString('id-ID'); }
    function formatDate(value) {
        if (!value) return '-';
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? escapeHtml(value) : new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(date);
    }
    function responseMessage(response, fallback) { return window.OG.responseMessage ? window.OG.responseMessage(response, fallback) : (response?.data?.message || fallback); }
    function toast(message, type) { if (window.OG.dom?.toast) window.OG.dom.toast(message, type || 'info'); }
    function statusLabel(map, value) { return map[value] || value || '-'; }

    function renderFilters() {
        return `
            <div class="toolbar">
                <label class="search"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input type="search" id="admin-order-search" placeholder="Cari ID, pelanggan, produk..." value="${escapeHtml(currentSearch)}"></label>
                <label>Status pesanan<select id="admin-order-status"><option value="">Semua</option>${Object.entries(orderStatuses).filter(([value]) => value !== 'delivered' || value === 'delivered').map(([value, label]) => '<option value="' + value + '"' + (currentOrderStatus === value ? ' selected' : '') + '>' + label + '</option>').join('')}</select></label>
                <label>Pembayaran<select id="admin-payment-status"><option value="">Semua</option>${Object.entries(paymentStatuses).map(([value, label]) => '<option value="' + value + '"' + (currentPaymentStatus === value ? ' selected' : '') + '>' + label + '</option>').join('')}</select></label>
                <label>Pengiriman<select id="admin-shipment-status"><option value="">Semua</option>${Object.entries(shipmentStatuses).map(([value, label]) => '<option value="' + value + '"' + (currentShipmentStatus === value ? ' selected' : '') + '>' + label + '</option>').join('')}</select></label>
            </div>`;
    }

    function renderOrders() {
        const body = orders.length ? orders.map(function (order) {
            const items = order.items || [];
            const itemName = items.length ? (items[0].product_name_snapshot || items[0].product_name || '-') : '-';
            const extra = items.length > 1 ? ' +' + (items.length - 1) + ' lainnya' : '';
            const payment = order.payment || {};
            const shipments = order.shipments || [];
            const shipment = shipments[0] || {};
            const shippingLabel = shipments.length ? statusLabel(shipmentStatuses, shipment.shipment_status) : 'Belum ada';
            const paymentLabel = statusLabel(paymentStatuses, payment.payment_status);
            const orderStatus = order.order_status || 'pending_payment';
            const orderStatusClass = orderStatus === 'delivered' || orderStatus === 'completed' ? 'ok' : orderStatus === 'pending_payment' ? 'warn' : orderStatus === 'cancelled' || orderStatus === 'refunded' ? 'bad' : 'info';
            const id = Number(order.order_id);
            return `
                <tr>
                    <td class="num">#${escapeHtml(order.order_number || id)}<small>${formatDate(order.created_at)}</small></td>
                    <td>${escapeHtml(order.customer ? order.customer.name : '-')}<small>${escapeHtml(order.customer ? order.customer.email : '')}</small></td>
                    <td class="muted">${escapeHtml(itemName + extra)}</td>
                    <td class="num">${formatRp(order.total_amount)}</td>
                    <td><span class="pill ${payment.payment_status === 'paid' ? 'ok' : payment.payment_status === 'failed' || payment.payment_status === 'cancelled' ? 'bad' : 'warn'}">${escapeHtml(paymentLabel)}</span><small>${escapeHtml(payment.payment_method || payment.provider || '-')}</small></td>
                    <td><span class="pill ${shipment.shipment_status === 'delivered' ? 'ok' : shipments.length ? 'info' : 'warn'}">${escapeHtml(shippingLabel)}</span></td>
                    <td><span class="pill ${orderStatusClass}">${escapeHtml(statusLabel(orderStatuses, orderStatus))}</span></td>
                    <td><a href="${escapeHtml(detailUrlBase + '/' + id)}" class="btn">Detail</a></td>
                </tr>`;
        }).join('') : '<tr><td colspan="8" class="muted">Tidak ada pesanan sesuai filter.</td></tr>';

        return renderFilters() + `
            <section class="card"><div class="table-wrap"><table>
                <thead><tr><th>ID / Tanggal</th><th>Pelanggan</th><th>Barang</th><th>Total</th><th>Pembayaran</th><th>Pengiriman</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>${body}</tbody>
            </table></div></section>
            <nav class="pagination" id="admin-order-pagination"><button type="button" class="btn" id="admin-order-prev" ${currentPage <= 1 ? 'disabled' : ''}>Sebelumnya</button><span>Halaman ${currentPage} dari ${Math.max(1, lastPage)} · ${total} pesanan</span><button type="button" class="btn" id="admin-order-next" ${currentPage >= lastPage ? 'disabled' : ''}>Berikutnya</button></nav>`;
    }

    function render() {
        const active = document.activeElement;
        const activeId = active ? active.id : '';
        const selectionStart = active?.selectionStart ?? null;
        const selectionEnd = active?.selectionEnd ?? null;
        container.innerHTML = renderOrders();
        wireEvents();
        if (activeId) {
            const restored = document.getElementById(activeId);
            restored?.focus();
            if (selectionStart != null && restored?.setSelectionRange) restored.setSelectionRange(selectionStart, selectionEnd);
        }
    }

    async function loadOrders() {
        const params = { per_page: 25, page: currentPage };
        if (currentSearch) params.search = currentSearch;
        if (currentOrderStatus) params.order_status = currentOrderStatus;
        if (currentPaymentStatus) params.payment_status = currentPaymentStatus;
        if (currentShipmentStatus) params.shipment_status = currentShipmentStatus;

        try {
            const res = await window.OG.api.adminOrders(params);
            if (!res.ok || !res.data) throw new Error(responseMessage(res, 'Gagal memuat pesanan'));
            orders = res.data.data || [];
            const meta = res.data.meta || {};
            total = Number(meta.total ?? orders.length);
            lastPage = Number(meta.last_page ?? 1);
            currentPage = Number(meta.current_page ?? currentPage);
            render();
        } catch (e) {
            console.error('Admin orders load error:', e);
            container.innerHTML = '<div class="card"><p>Gagal memuat daftar pesanan. Coba lagi nanti.</p></div>';
        }
    }

    function reloadFromFirstPage() { currentPage = 1; loadOrders(); }
    function wireEvents() {
        document.getElementById('admin-order-search')?.addEventListener('input', function () { currentSearch = this.value.trim(); reloadFromFirstPage(); });
        document.getElementById('admin-order-status')?.addEventListener('change', function () { currentOrderStatus = this.value; reloadFromFirstPage(); });
        document.getElementById('admin-payment-status')?.addEventListener('change', function () { currentPaymentStatus = this.value; reloadFromFirstPage(); });
        document.getElementById('admin-shipment-status')?.addEventListener('change', function () { currentShipmentStatus = this.value; reloadFromFirstPage(); });
        document.getElementById('admin-order-prev')?.addEventListener('click', function () { if (currentPage > 1) { currentPage -= 1; loadOrders(); } });
        document.getElementById('admin-order-next')?.addEventListener('click', function () { if (currentPage < lastPage) { currentPage += 1; loadOrders(); } });
    }

    await loadOrders();
})();
</script>
@endpush
