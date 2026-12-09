@extends('layouts.admin')

@section('title', 'Detail pesanan')
@section('heading', 'Detail pesanan')

@section('actions')
    <a href="{{ route('admin.orders') }}" class="btn">Kembali ke pesanan</a>
@endsection

@section('content')
<div id="admin-order-detail"><p>Memuat pesanan...</p></div>
@endsection

@push('scripts')
<script>
(async function () {
    const orderId = @json($order);
    const container = document.getElementById('admin-order-detail');
    const token = localStorage.getItem('oldigoldi_token');

    const orderStatuses = {
        pending_payment: 'Menunggu pembayaran', paid: 'Dibayar', processing: 'Diproses', shipped: 'Dikirim',
        delivered: 'Pesanan tiba', completed: 'Selesai', cancelled: 'Dibatalkan', refunded: 'Dikembalikan',
    };
    const paymentStatuses = { pending: 'Menunggu', paid: 'Dibayar', failed: 'Gagal', expired: 'Kedaluwarsa', cancelled: 'Dibatalkan', refunded: 'Dikembalikan' };
    const shipmentStatuses = {
        pending: 'Pending', label_created: 'Label dibuat', picked_up: 'Dijemput', in_transit: 'Dalam perjalanan',
        out_for_delivery: 'Diantar', delivered: 'Terkirim', failed: 'Gagal', returned: 'Dikembalikan', cancelled: 'Dibatalkan', unknown: 'Tidak diketahui',
    };

    let order = null;

    function escapeHtml(value) { return String(value == null ? '' : value).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[c]); }
    function formatRp(value) { return 'Rp ' + Number(value || 0).toLocaleString('id-ID'); }
    function formatDate(value) { if (!value) return '-'; const d = new Date(value); return Number.isNaN(d.getTime()) ? escapeHtml(value) : new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(d); }
    function responseMessage(response, fallback) { return window.OG.responseMessage ? window.OG.responseMessage(response, fallback) : (response?.data?.message || fallback); }
    function toast(message, type) { if (window.OG.dom?.toast) window.OG.dom.toast(message, type || 'info'); }
    function label(map, value) { return map[value] || value || '-'; }

    function render() {
        if (!order) return;
        const items = order.items || [];
        const payment = order.payment || {};
        const shipments = order.shipments || [];
        const history = order.status_histories || [];
        const canCreateShipment = ['paid', 'processing'].includes(order.order_status);
        const shippingAddress = [order.shipping_address_line, order.shipping_district, order.shipping_city, order.shipping_province, order.shipping_postal_code].filter(Boolean).join(', ');

        container.innerHTML = `
            <section class="card">
                <div class="card-head"><div><h2>#${escapeHtml(order.order_number || order.order_id)}</h2><p class="muted">${formatDate(order.created_at)} · ${escapeHtml(label(orderStatuses, order.order_status))}</p></div><span class="pill info">${escapeHtml(order.customer_note || 'Tidak ada catatan')}</span></div>
                <div class="card-body"><p><strong>Customer note:</strong> ${escapeHtml(order.customer_note || '-')}</p></div>
            </section>

            <div class="form-grid" style="margin-top:1rem;">
                <div class="stack">
                    <section class="card"><div class="card-head"><h2>Barang</h2></div><div class="table-wrap"><table><thead><tr><th>Produk</th><th>SKU</th><th>Harga</th><th>Qty</th><th>Total</th></tr></thead><tbody>
                        ${items.map(item => `<tr><td><strong>${escapeHtml(item.product_name_snapshot || item.product_name || 'Produk')}</strong></td><td>${escapeHtml(item.sku_snapshot || '-')}</td><td class="num">${formatRp(item.unit_price)}</td><td class="num">${Number(item.quantity || 0)}</td><td class="num">${formatRp(item.line_total ?? (Number(item.unit_price || 0) * Number(item.quantity || 0)))}</td></tr>`).join('') || '<tr><td colspan="5">Tidak ada barang.</td></tr>'}
                    </tbody></table></div></section>

                    <section class="card"><div class="card-head"><h2>Ringkasan</h2></div><div class="card-body">
                        <p>Subtotal: <strong>${formatRp(order.subtotal)}</strong></p><p>Ongkos pengiriman: <strong>${formatRp(order.shipping_cost)}</strong></p><p>Diskon: <strong>${formatRp(order.discount_amount)}</strong></p><p>Total: <strong>${formatRp(order.total_amount)}</strong></p>
                    </div></section>
                </div>

                <div class="stack">
                    <section class="card"><div class="card-head"><h2>Pengiriman</h2></div><div class="card-body">
                        <p><strong>${escapeHtml(order.recipient_name || '-')}</strong> · ${escapeHtml(order.recipient_phone || '-')}</p><p>${escapeHtml(shippingAddress || '-')}</p>
                        <hr><p><strong>Kurir:</strong> ${escapeHtml(shipments[0]?.courier_name || shipments[0]?.courier_code || '-')}</p><p><strong>Resi:</strong> ${escapeHtml(shipments[0]?.tracking_number || '-')}</p>
                    </div></section>

                    <section class="card"><div class="card-head"><h2>Pembayaran</h2></div><div class="card-body">
                        <p><strong>Status:</strong> ${escapeHtml(label(paymentStatuses, payment.payment_status))}</p><p><strong>Provider:</strong> ${escapeHtml(payment.provider || '-')}</p><p><strong>Metode:</strong> ${escapeHtml(payment.payment_method || '-')}</p><p><strong>Invoice / provider order:</strong> ${escapeHtml(payment.provider_order_id || '-')}</p><p><strong>Transaction:</strong> ${escapeHtml(payment.provider_transaction_id || '-')}</p><p><strong>Amount:</strong> ${formatRp(payment.amount)}</p><p><strong>Paid at:</strong> ${formatDate(payment.paid_at)}</p><p><strong>Expires at:</strong> ${formatDate(payment.expires_at)}</p>${payment.payment_url ? '<p><a href="' + escapeHtml(payment.payment_url) + '" target="_blank" rel="noopener">Payment URL</a></p>' : ''}
                    </div></section>
                </div>
            </div>

            <section class="card" style="margin-top:1rem;"><div class="card-head"><h2>Ubah status pesanan</h2></div><form id="admin-order-status-form" class="card-body"><div class="fields"><div class="field"><label for="order-status">Status</label><select id="order-status" name="status">${Object.entries(orderStatuses).filter(([value]) => value !== 'delivered' || value === 'delivered').map(([value, text]) => '<option value="' + value + '"' + (order.order_status === value ? ' selected' : '') + '>' + text + '</option>').join('')}</select></div><div class="field full"><label for="order-status-note">Catatan status</label><textarea id="order-status-note" name="note"></textarea></div></div><button type="submit" class="btn btn-primary">Simpan status</button><p class="error" id="order-status-error" style="display:none;"></p></form></section>

            <section class="card" style="margin-top:1rem;"><div class="card-head"><h2>Shipment</h2></div><div class="card-body">
                ${shipments.map(shipment => `
                    <article data-shipment-id="${Number(shipment.shipment_id)}" style="margin-bottom:1rem;">
                        <p><strong>${escapeHtml(label(shipmentStatuses, shipment.shipment_status))}</strong> · ${escapeHtml(shipment.tracking_provider || '-')}</p><p>Kurir ${escapeHtml(shipment.courier_name || shipment.courier_code || '-')} · Resi ${escapeHtml(shipment.tracking_number || '-')}</p><p>Dikirim ${formatDate(shipment.shipped_at)} · Tiba ${formatDate(shipment.delivered_at)} · Sync ${formatDate(shipment.last_synced_at)}</p>
                        <div class="row-actions"><button type="button" class="btn sync-shipment" data-shipment-id="${Number(shipment.shipment_id)}">Sync tracking</button><button type="button" class="btn cancel-shipment" data-shipment-id="${Number(shipment.shipment_id)}">Batalkan shipment</button></div>
                        <div style="margin-top:.5rem;"><strong>Event kurir</strong><ul>${(shipment.tracking_events || []).map(event => '<li>' + escapeHtml(formatDate(event.happened_at)) + ' · ' + escapeHtml(event.description || event.event_status || event.event_code || 'Update') + '</li>').join('') || '<li class="muted">Belum ada event.</li>'}</ul></div>
                    </article>`).join('') || '<p class="muted">Belum ada shipment.</p>'}

                ${canCreateShipment ? `
                    <hr><h3>Buat shipment</h3><form id="create-shipment-form" class="fields">
                        <div class="field"><label for="courier_company">Courier company *</label><input id="courier_company" name="courier_company" required maxlength="60"></div>
                        <div class="field"><label for="courier_type">Courier type *</label><input id="courier_type" name="courier_type" required maxlength="60"></div>
                        <div class="field"><label for="delivery_type">Delivery type</label><select id="delivery_type" name="delivery_type"><option value="now">Now</option><option value="scheduled">Scheduled</option></select></div>
                        <div class="field"><label for="delivery_date">Delivery date</label><input id="delivery_date" name="delivery_date" type="date"></div>
                        <div class="field"><label for="delivery_time">Delivery time</label><input id="delivery_time" name="delivery_time" type="time"></div>
                        <div class="field"><label for="courier_insurance">Insurance</label><input id="courier_insurance" name="courier_insurance" type="number" min="0" step="1"></div>
                        <div class="field full"><label for="order_note">Order note</label><textarea id="order_note" name="order_note"></textarea></div>
                        <div class="field full"><button type="submit" class="btn btn-primary">Buat shipment</button></div><p class="error" id="create-shipment-error" style="display:none;"></p>
                    </form>` : '<p class="muted">Buat shipment hanya untuk pesanan <code>paid</code> / <code>processing</code>.</p>'}
            </div></section>

            <section class="card" style="margin-top:1rem;"><div class="card-head"><h2>Riwayat status</h2></div><div class="card-body"><ul>${history.map(item => '<li>' + formatDate(item.changed_at) + ' · ' + escapeHtml(label(orderStatuses, item.old_status)) + ' → ' + escapeHtml(label(orderStatuses, item.new_status)) + (item.note ? ' · ' + escapeHtml(item.note) : '') + '</li>').join('') || '<li class="muted">Belum ada riwayat.</li>'}</ul></div></section>`;

        wireEvents();
    }

    async function reload() {
        const response = await window.OG.api.order(orderId);
        if (!response.ok || !response.data || !response.data.data) throw new Error(responseMessage(response, 'Pesanan tidak ditemukan'));
        order = response.data.data;
        render();
    }

    async function updateStatus(status, note) {
        const previousStatus = order.order_status;
        const errorEl = document.getElementById('order-status-error');
        if (errorEl) errorEl.style.display = 'none';
        try {
            const response = await window.OG.api.updateOrderStatus(orderId, status, note);
            if (!response.ok) throw new Error(responseMessage(response, 'Gagal mengubah status'));
            order = response.data.data;
            render();
            toast('Status pesanan diperbarui', 'success');
        } catch (e) {
            if (order) order.order_status = previousStatus;
            render();
            const restoredError = document.getElementById('order-status-error');
            if (restoredError) { restoredError.textContent = e.message || 'Gagal mengubah status'; restoredError.style.display = 'block'; }
            toast(e.message || 'Gagal mengubah status', 'error');
            throw e;
        }
    }

    async function createShipment(form) {
        const errorEl = document.getElementById('create-shipment-error');
        if (errorEl) errorEl.style.display = 'none';
        const payload = Object.fromEntries(new FormData(form).entries());
        payload.delivery_date = payload.delivery_date || null;
        payload.delivery_time = payload.delivery_time || null;
        payload.order_note = payload.order_note || null;
        payload.courier_insurance = payload.courier_insurance === '' ? null : Number(payload.courier_insurance || 0);

        try {
            const response = await window.OG.api.createShipment(orderId, payload);
            if (!response.ok) throw new Error(responseMessage(response, 'Gagal membuat shipment'));
            toast('Shipment dibuat', 'success');
            await reload();
        } catch (e) { if (errorEl) { errorEl.textContent = e.message || 'Gagal membuat shipment'; errorEl.style.display = 'block'; } toast(e.message || 'Gagal membuat shipment', 'error'); }
    }

    async function syncShipment(shipmentId, button) {
        if (button) button.disabled = true;
        try { const response = await window.OG.api.syncShipment(shipmentId); if (!response.ok) throw new Error(responseMessage(response, 'Gagal sync')); await reload(); toast('Tracking disinkronkan', 'success'); }
        catch (e) { toast(e.message || 'Gagal sync', 'error'); if (button) button.disabled = false; }
    }

    async function cancelShipment(shipmentId, button) {
        if (!window.confirm('Batalkan shipment ini?')) return;
        if (button) button.disabled = true;
        try { const response = await window.OG.api.cancelShipment(shipmentId); if (!response.ok) throw new Error(responseMessage(response, 'Gagal membatalkan shipment')); await reload(); toast('Shipment dibatalkan', 'success'); }
        catch (e) { toast(e.message || 'Gagal membatalkan shipment', 'error'); if (button) button.disabled = false; }
    }

    function wireEvents() {
        document.getElementById('admin-order-status-form')?.addEventListener('submit', async function (event) {
            event.preventDefault();
            try { await updateStatus(this.elements.status.value, this.elements.note.value || null); } catch (e) { /* displayed */ }
        });
        document.getElementById('create-shipment-form')?.addEventListener('submit', async function (event) { event.preventDefault(); if (this.reportValidity()) await createShipment(this); });
        document.querySelectorAll('.sync-shipment').forEach(button => button.addEventListener('click', function () { syncShipment(this.dataset.shipmentId, this); }));
        document.querySelectorAll('.cancel-shipment').forEach(button => button.addEventListener('click', function () { cancelShipment(this.dataset.shipmentId, this); }));
    }

    if (!token) { container.innerHTML = '<div class="card"><h2>Login diperlukan</h2><a href="/login" class="btn btn-primary">Masuk</a></div>'; return; }

    try { await reload(); } catch (e) { container.innerHTML = '<div class="card"><p>Gagal memuat pesanan. ' + escapeHtml(e.message || '') + '</p></div>'; }
})();
</script>
@endpush
