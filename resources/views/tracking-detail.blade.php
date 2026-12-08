@extends('layouts.app')

@section('title', 'Lacak Pengiriman | OLDI.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/tracking-detail.css') }}">
@endpush

@section('content')
<div class="td">
    <a href="{{ route('akun.tracking') }}" class="td-back">
        <svg viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
        Kembali ke pengiriman
    </a>

    <header class="td-head">
        <h1>Lacak pesanan</h1>
        <p class="td-no" id="tracking-order-number">—</p>
    </header>

    <div id="tracking-detail">
        <p>Memuat pengiriman...</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
(async function () {
    const container = document.getElementById('tracking-detail');
    const orderNumber = document.getElementById('tracking-order-number');
    const query = new URLSearchParams(window.location.search);
    const orderId = query.get('order_id') || query.get('pesanan');
    const token = localStorage.getItem('oldigoldi_token');

    const statusLabels = {
        pending_payment: 'Menunggu pembayaran',
        paid: 'Pembayaran diterima',
        processing: 'Pengemasan',
        shipped: 'Sedang dikirim',
        delivered: 'Pesanan tiba',
        completed: 'Selesai',
        cancelled: 'Dibatalkan',
        refunded: 'Dikembalikan',
    };

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character];
        });
    }

    function formatRp(value) {
        return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    }

    function formatDateTime(value) {
        if (!value) return '';
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return String(value);
        return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(date);
    }

    if (!token || !orderId) {
        container.innerHTML = `<section class="td-card"><h2>Pesanan tidak ditemukan</h2><p>Pilih pesanan dari halaman tracking.</p></section>`;
        return;
    }

    try {
        const response = await window.OG.api.order(orderId);
        if (!response.ok || !response.data || !response.data.data) throw new Error('Order not found');
        const order = response.data.data;
        const items = order.items || [];
        const shipments = order.shipments || [];
        const shipment = shipments[0] || null;
        const trackingEvents = shipment ? (shipment.tracking_events || []) : [];
        const history = order.status_histories && order.status_histories.length
            ? order.status_histories
            : [{ new_status: order.order_status, changed_at: order.created_at, note: null }];
        const shipmentStatus = shipment ? (shipment.shipment_status || 'unknown') : 'belum ada shipment';
        const shippingAddress = [
            order.shipping_address_line,
            order.shipping_district,
            order.shipping_city,
            order.shipping_province,
            order.shipping_postal_code,
        ].filter(Boolean).join(', ');

        orderNumber.textContent = order.order_number || order.order_id;

        container.innerHTML = `
            <div class="td-grid">
                <section class="td-card td-progress">
                    <h2>Progres pesanan</h2>
                    <p>${escapeHtml(statusLabels[order.order_status] || order.order_status || '-')}</p>
                    <ol class="td-steps">
                        ${history.map(function (event, index) {
                            const isDone = index < history.length - 1;
                            const isNow = index === history.length - 1;
                            const status = event.new_status || 'pending_payment';
                            return `
                                <li class="td-step ${isDone ? 'is-done' : ''} ${isNow ? 'is-now' : 'is-next'} ${isNow && status === 'delivered' ? 'is-final' : ''}">
                                    <span class="td-dot">${isDone || isNow && status === 'delivered' ? '<svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>' : ''}</span>
                                    <div class="td-step-body">
                                        <strong>${escapeHtml(statusLabels[status] || status)}</strong>
                                        <p>${escapeHtml(event.note || 'Status pesanan diperbarui.')}</p>
                                        ${event.changed_at ? '<time>' + escapeHtml(formatDateTime(event.changed_at)) + '</time>' : ''}
                                    </div>
                                </li>`;
                        }).join('')}
                    </ol>

                    ${trackingEvents.length ? `
                        <h3>Event kurir</h3>
                        <ol class="td-steps">
                            ${trackingEvents.map(function (event) {
                                return `
                                    <li class="td-step is-done">
                                        <span class="td-dot"></span>
                                        <div class="td-step-body">
                                            <strong>${escapeHtml(event.description || event.event_status || event.event_code || 'Update kurir')}</strong>
                                            <p>${escapeHtml(event.location || '')}</p>
                                            ${event.happened_at ? '<time>' + escapeHtml(formatDateTime(event.happened_at)) + '</time>' : ''}
                                        </div>
                                    </li>`;
                            }).join('')}
                        </ol>` : ''}
                </section>

                <aside class="td-side">
                    <section class="td-card">
                        <h2>Pengiriman</h2>
                        <dl class="td-info">
                            <div><dt>Kurir</dt><dd>${escapeHtml(shipment ? (shipment.courier_name || shipment.courier_code || '-') : '-')}</dd></div>
                            <div><dt>Nomor resi</dt><dd class="td-resi">${escapeHtml(shipment && shipment.tracking_number || '-')}</dd></div>
                            <div><dt>Status pengiriman</dt><dd>${escapeHtml(shipmentStatus)}</dd></div>
                            <div><dt>Dikirim ke</dt><dd>${escapeHtml(shippingAddress || '-')}</dd></div>
                        </dl>
                    </section>

                    <section class="td-card">
                        <h2>Barang</h2>
                        <ul class="td-items">
                            ${items.map(function (item) {
                                return `
                                    <li>
                                        <span class="td-thumb"></span>
                                        <div>
                                            <strong>${escapeHtml(item.product_name_snapshot || 'Produk')}</strong>
                                            <span class="td-qty">${Number(item.quantity || 0)} unit</span>
                                        </div>
                                    </li>`;
                            }).join('')}
                        </ul>
                        <div class="td-total"><span>Total</span><strong>${formatRp(order.total_amount)}</strong></div>
                    </section>
                </aside>
            </div>`;
    } catch (e) {
        console.error('Tracking detail load error:', e);
        container.innerHTML = '<section class="td-card"><h2>Gagal memuat pengiriman</h2><p>Coba lagi nanti.</p></section>';
    }
})();
</script>
@endpush
