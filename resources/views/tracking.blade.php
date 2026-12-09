@extends('layouts.app')

@section('title', 'Tracking | OLDI.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/tracking.css') }}">
@endpush

@section('content')
<div class="tr">
    <a href="{{ route('explore') }}" class="tr-back">
        <svg viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
        Kembali ke belanja
    </a>

    <header class="tr-head">
        <span class="tr-eyebrow">Tracking OLDI</span>
        <h1>Pengirimanmu.</h1>
        <p>Lihat semua pesanan yang sedang diproses, dalam perjalanan, atau sudah tiba.</p>
    </header>

    <div id="tracking-orders">
        <section class="tr-empty"><p>Memuat pesanan...</p></section>
    </div>
</div>
@endsection

@push('scripts')
<script>
(async function () {
    const container = document.getElementById('tracking-orders');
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

    function formatDate(value) {
        if (!value) return '-';
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return String(value);
        return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(date);
    }

    function emptyState() {
        return `
            <section class="tr-empty">
                <span class="tr-empty-icon">
                    <svg viewBox="0 0 48 48"><path d="M4 14h23v20H4z"/><path d="M27 20h8l7 7v7H27z"/><circle cx="14" cy="36" r="3.5"/><circle cx="35" cy="36" r="3.5"/><path d="M9 21h9M9 26h6"/></svg>
                </span>
                <h2>Belum ada pengiriman</h2>
                <p>Setelah checkout berhasil, pesanan dan progres pengirimannya akan muncul di sini.</p>
                <a href="{{ route('explore') }}" class="tr-cta">Jelajahi produk</a>
            </section>`;
    }

    if (!token) {
        container.innerHTML = `
            <section class="tr-empty">
                <h2>Login diperlukan</h2>
                <p>Masuk untuk melihat pesanan dan pengirimanmu.</p>
                <a href="{{ route('login') }}?returnTo={{ urlencode(request()->getRequestUri()) }}" class="tr-cta">Masuk</a>
            </section>`;
        return;
    }

    try {
        const response = await window.OG.api.orders({ per_page: 50 });
        if (!response.ok || !response.data) throw new Error('Failed to load orders');
        const orders = response.data.data || [];

        if (!orders.length) {
            container.innerHTML = emptyState();
            return;
        }

        container.innerHTML = `
            <section class="tr-list">
                ${orders.map(function (order) {
                    const items = order.items || [];
                    const shipments = order.shipments || [];
                    const shipment = shipments[0] || null;
                    const courier = shipment ? (shipment.courier_name || shipment.courier_code || '-') : 'Belum ada kurir';
                    const eta = shipment && (shipment.delivered_at || shipment.shipped_at) ? formatDate(shipment.delivered_at || shipment.shipped_at) : '-';
                    const status = order.order_status || 'pending_payment';
                    const shipped = status === 'shipped' || status === 'delivered' || status === 'completed';

                    return `
                        <article class="tr-order">
                            <div class="tr-order-top">
                                <div>
                                    <span class="tr-no">${escapeHtml(order.order_number || order.order_id)}</span>
                                    <span class="tr-date">Dipesan ${formatDate(order.created_at)}</span>
                                </div>
                                <span class="tr-status ${shipped ? 'is-ship' : 'is-pack'}">${escapeHtml(statusLabels[status] || status)}</span>
                            </div>
                            <ul class="tr-items">
                                ${items.map(function (item) {
                                    return `
                                        <li>
                                            <span class="tr-thumb"></span>
                                            <div class="tr-item-info">
                                                <span class="tr-cat">${escapeHtml(item.sku_snapshot || '')}</span>
                                                <strong>${escapeHtml(item.product_name_snapshot || 'Produk')}</strong>
                                                <span class="tr-qty">${Number(item.quantity || 0)} unit</span>
                                            </div>
                                            <span class="tr-price">${formatRp(item.line_total ?? (Number(item.unit_price || 0) * Number(item.quantity || 0)))}</span>
                                        </li>`;
                                }).join('')}
                            </ul>
                            <div class="tr-order-foot">
                                <div class="tr-ship"><span>Kurir</span><strong>${escapeHtml(courier)}</strong></div>
                                <div class="tr-ship"><span>Waktu kirim</span><strong>${escapeHtml(eta)}</strong></div>
                                <div class="tr-ship"><span>Total</span><strong>${formatRp(order.total_amount)}</strong></div>
                                <a href="{{ route('akun.tracking.detail') }}?order_id=${encodeURIComponent(order.order_id)}" class="tr-detail">
                                    Lihat pengiriman
                                </a>
                            </div>
                        </article>`;
                }).join('')}
            </section>`;
    } catch (e) {
        console.error('Tracking load error:', e);
        container.innerHTML = '<section class="tr-empty"><h2>Gagal memuat pengiriman</h2><p>Coba lagi nanti.</p></section>';
    }
})();
</script>
@endpush
