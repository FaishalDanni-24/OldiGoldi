@extends('layouts.app')

@section('title', 'Checkout | OLDI.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/checkout.css') }}">
@endpush

@section('content')
<section class="co">
    <a href="{{ url('/explore') }}" class="co-back">
        <svg viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
        Kembali ke belanja
    </a>

    <div class="co-head">
        <h1>Checkout.</h1>
    </div>

    <div class="co-grid" id="checkout-container">
    </div>
</section>

@push('scripts')
<script>
// Checkout — real cart + reusable addresses; server recalculates all totals.
(async function () {
    const container = document.getElementById('checkout-container');

    function getToken() {
        return localStorage.getItem('oldigoldi_token');
    }

    function readCustomerNote() {
        try { return sessionStorage.getItem('oldigoldi_customer_note') || ''; } catch (e) { return ''; }
    }

    // Require authentication
    if (!getToken()) {
        container.innerHTML = `
            <div class="co-card">
                <div class="co-card-head"><h2>Login diperlukan</h2></div>
                <p>Anda harus login untuk melanjutkan checkout.</p>
                <a href="/login?returnTo=/checkout" class="co-pay">Masuk</a>
            </div>
        `;
        return;
    }

    let cart = null;
    let addresses = [];
    let selectedAddressId = null;
    let isRendered = false;

    function formatRp(n) {
        if (n == null) return 'Rp 0';
        return 'Rp ' + Number(n).toLocaleString('id-ID');
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character];
        });
    }

    function responseMessage(response, fallback) {
        if (window.OG.responseMessage) return window.OG.responseMessage(response, fallback);
        return (response && response.data && response.data.message) || fallback;
    }

    function productImage(product) {
        const images = Array.isArray(product.images) ? product.images : [];
        const primary = images.find(img => img.is_primary) || images[0] || product.primary_image;
        return primary ? primary.image_url : '';
    }

    function addressId(address) {
        return Number(address.address_id);
    }

    async function loadData() {
        if (!isRendered) container.innerHTML = '<p>Memuat checkout...</p>';

        try {
            const [cartRes, addrRes] = await Promise.all([
                window.OG.api.cart({ ignoreUnauthorized: true }),
                window.OG.api.addresses(),
            ]);

            if (!cartRes.ok || !cartRes.data) throw new Error('Failed to load cart');
            cart = cartRes.data.data;

            if (addrRes.ok && addrRes.data) {
                addresses = addrRes.data.data || [];
            } else {
                addresses = [];
            }

            if (!cart || !cart.items || cart.items.length === 0) {
                isRendered = false;
                container.innerHTML = `
                    <div class="co-card">
                        <div class="co-card-head"><h2>Keranjang kosong</h2></div>
                        <p>Belum ada barang di keranjang. <a href="{{ url('/explore') }}">Mulai belanja</a></p>
                    </div>
                `;
                return;
            }

            renderCheckout();
        } catch (e) {
            console.error('Checkout load error:', e);
            container.innerHTML = '<p>Gagal memuat data checkout. Coba lagi nanti.</p>';
        }
    }

    function renderCheckout() {
        const items = cart.items || [];
        const checkoutItems = items.filter(function (it) {
            const p = it.product || {};
            const quantity = Number(it.quantity || 0);
            return p.product_status === 'active' && Number(p.stock || 0) >= quantity && quantity >= 1;
        });
        const blockedItems = items.filter(it => !checkoutItems.includes(it));
        const subtotal = checkoutItems.reduce((sum, it) => sum + (Number(it.product?.price || 0) * Number(it.quantity || 0)), 0);
        const shippingCost = 0;
        const discountAmount = 0;
        const grandTotal = Math.max(0, subtotal + shippingCost - discountAmount);
        const units = checkoutItems.reduce((sum, it) => sum + Number(it.quantity || 0), 0);

        const hasAddress = addresses.length > 0;
        if (hasAddress) {
            const ids = addresses.map(addressId);
            if (!ids.includes(Number(selectedAddressId))) {
                const defaultAddress = addresses.find(a => a.is_default) || addresses[0];
                selectedAddressId = addressId(defaultAddress);
            }
        } else {
            selectedAddressId = null;
        }

        const addressOptions = addresses.map(function (a) {
            const selected = Number(selectedAddressId) === addressId(a) ? ' selected' : '';
            return '<option value="' + escapeHtml(a.address_id) + '"' + selected + '>' +
                escapeHtml((a.address_label ? a.address_label + ' - ' : '') + a.recipient_name + ', ' + a.address_line + ', ' + a.city) +
                '</option>';
        }).join('');

        const itemMarkup = checkoutItems.map(function (it) {
            const p = it.product || {};
            const imageUrl = productImage(p);
            const quantity = Number(it.quantity || 1);
            const price = Number(p.price || 0);
            const itemId = String(it.cart_item_id);
            const stock = Number(p.stock || 0);
            const category = p.category ? p.category.category_name : 'Elektronik';

            return `
                <div class="co-item" data-cart-item-id="${escapeHtml(itemId)}">
                    <div class="co-thumb">
                        ${imageUrl ? '<img src="' + escapeHtml(imageUrl) + '" alt="' + escapeHtml(p.product_name || '') + '" style="width:100%;height:100%;object-fit:cover;">' :
                         '<svg viewBox="0 0 24 24" width="30" height="30"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/></svg>'}
                    </div>
                    <div class="co-item-info">
                        <small>${escapeHtml(category)}</small>
                        <h3>${escapeHtml(p.product_name || 'Produk')}</h3>
                        <p>${formatRp(price)}</p>
                        <div class="qty checkout-qty">
                            <button type="button" class="checkout-qty-minus" aria-label="Kurangi jumlah ${escapeHtml(p.product_name || '')}" ${quantity <= 1 ? 'disabled' : ''}>−</button>
                            <span class="checkout-quantity">${quantity}</span>
                            <button type="button" class="checkout-qty-plus" aria-label="Tambah jumlah ${escapeHtml(p.product_name || '')}" ${stock && quantity >= stock ? 'disabled' : ''}>+</button>
                            <button type="button" class="checkout-remove" aria-label="Hapus ${escapeHtml(p.product_name || '')}">
                                <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg>
                            </button>
                        </div>
                    </div>
                    <strong class="co-item-price">${formatRp(price * quantity)}</strong>
                </div>`;
        }).join('');

        const addressForm = `
            <details class="co-address-form" id="checkout-address-details" ${hasAddress ? '' : 'open'}>
                <summary>Tambah alamat baru</summary>
                <form id="checkout-address-form">
                    <div class="set-grid">
                        <div class="auth-field full"><label for="checkout-address-label">Label alamat</label><input id="checkout-address-label" name="address_label" type="text" maxlength="50" placeholder="Rumah / Kantor"></div>
                        <div class="auth-field"><label for="checkout-recipient-name">Nama penerima <span aria-hidden="true">*</span></label><input id="checkout-recipient-name" name="recipient_name" type="text" maxlength="120" required></div>
                        <div class="auth-field"><label for="checkout-recipient-phone">Nomor telepon <span aria-hidden="true">*</span></label><input id="checkout-recipient-phone" name="recipient_phone" type="tel" maxlength="30" required></div>
                        <div class="auth-field full"><label for="checkout-address-line">Baris alamat <span aria-hidden="true">*</span></label><input id="checkout-address-line" name="address_line" type="text" maxlength="500" required></div>
                        <div class="auth-field"><label for="checkout-district">Kecamatan</label><input id="checkout-district" name="district" type="text" maxlength="100"></div>
                        <div class="auth-field"><label for="checkout-city">Kota <span aria-hidden="true">*</span></label><input id="checkout-city" name="city" type="text" maxlength="100" required></div>
                        <div class="auth-field"><label for="checkout-province">Provinsi</label><input id="checkout-province" name="province" type="text" maxlength="100"></div>
                        <div class="auth-field"><label for="checkout-postal-code">Kode pos</label><input id="checkout-postal-code" name="postal_code" type="text" inputmode="numeric" maxlength="15"></div>
                        <label class="auth-field full"><input id="checkout-address-default" name="is_default" type="checkbox" value="1" ${hasAddress ? '' : 'checked'}> Jadikan alamat utama</label>
                    </div>
                    <p class="co-warn" id="checkout-address-error" style="display:none;"></p>
                    <button type="submit" class="co-pay" id="checkout-address-submit">Simpan alamat</button>
                </form>
            </details>`;

        container.innerHTML = `
            <div class="co-main">
                <section class="co-card">
                    <div class="co-card-head line">
                        <h2 class="co-title">Pesanan Pilihan</h2>
                        <span class="co-tag">OLDI Checked</span>
                    </div>
                    ${itemMarkup}
                    ${blockedItems.length ? '<p class="co-warn">Sebagian produk tidak dapat diproses + tetap di keranjang. Total hanya menghitung produk valid.</p>' : ''}
                </section>

                <section class="co-card co-ship">
                    <div class="co-ship-head">
                        <div>
                            <p class="co-ship-title">
                                <svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                Alamat Pengiriman
                            </p>
                            <h2>Pilih alamat pengiriman</h2>
                        </div>
                    </div>
                    ${hasAddress
                        ? '<select id="checkout-address" class="co-address-select">' + addressOptions + '</select>'
                        : '<p class="co-note">Belum ada alamat pengiriman. Tambahkan alamat baru di bawah.</p>'
                    }
                    ${addressForm}
                </section>

                <section class="co-card co-method">
                    <div class="co-method-head"><h2>Metode pembayaran</h2></div>
                    <p class="co-note">Pembayaran diproses melalui DOKU. Pilih metode pembayaran di halaman pembayaran.</p>
                </section>
            </div>

            <aside class="co-summary">
                <div class="co-total-top">
                    <p class="co-eyebrow">Total pembayaran</p>
                    <p class="co-amount" id="checkout-total">${formatRp(grandTotal)}</p>
                    <p class="co-sub">Total ditagih sesuai rincian di samping</p>
                </div>

                <div class="co-summary-body">
                    <h3>Rincian biaya</h3>
                    <div class="co-rows">
                        <div class="co-row"><span>Harga barang (${units} unit)</span><strong>${formatRp(subtotal)}</strong></div>
                        <div class="co-row"><span>Ongkos pengiriman</span><strong>Gratis</strong></div>
                        <div class="co-row"><span>Diskon</span><strong>${formatRp(discountAmount)}</strong></div>
                        <div class="co-row"><span>Subtotal</span><strong>${formatRp(subtotal)}</strong></div>
                    </div>

                    <div class="co-total-row">
                        <span>Total</span>
                        <strong>${formatRp(grandTotal)}</strong>
                    </div>

                    <p class="co-warn" id="checkout-error" style="display:none;"></p>

                    <button type="button" class="co-pay" id="checkout-pay-btn" ${!hasAddress ? 'disabled' : ''}>
                        Bayar ${formatRp(grandTotal)}
                        <svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </button>
                    ${!hasAddress ? '<p class="co-warn">Pilih alamat pengiriman sebelum membayar.</p>' : ''}
                </div>
            </aside>
        `;

        isRendered = true;
        wireCheckout(grandTotal);
    }

    function findCartItem(itemId) {
        return (cart.items || []).find(it => String(it.cart_item_id) === String(itemId));
    }

    async function updateCheckoutQuantity(itemId, quantity) {
        const error = document.getElementById('checkout-error');
        if (error) error.style.display = 'none';

        try {
            if (quantity < 1) return await removeCheckoutItem(itemId);
            const response = await window.OG.api.updateCartItem(itemId, quantity);
            if (!response.ok) {
                showCheckoutError(responseMessage(response, 'Gagal memperbarui jumlah'));
                return;
            }
            await refreshCartAndCheckout();
        } catch (e) {
            showCheckoutError('Gagal memperbarui jumlah');
        }
    }

    async function removeCheckoutItem(itemId) {
        const error = document.getElementById('checkout-error');
        if (error) error.style.display = 'none';

        try {
            const response = await window.OG.api.removeCartItem(itemId);
            if (!response.ok) {
                showCheckoutError(responseMessage(response, 'Gagal menghapus produk'));
                return;
            }
            await refreshCartAndCheckout();
        } catch (e) {
            showCheckoutError('Gagal menghapus produk');
        }
    }

    async function refreshCartAndCheckout() {
        if (window.OG.refreshCart) {
            await window.OG.refreshCart(); // dispatches cart:updated → loadData
        } else {
            await loadData();
        }
    }

    function showCheckoutError(message) {
        const error = document.getElementById('checkout-error');
        if (error) {
            error.textContent = message;
            error.style.display = 'block';
        }
        if (window.OG.dom && window.OG.dom.toast) window.OG.dom.toast(message, 'error');
    }

    async function createCheckoutAddress(form) {
        const addressError = document.getElementById('checkout-address-error');
        const submitBtn = document.getElementById('checkout-address-submit');
        if (addressError) addressError.style.display = 'none';
        if (submitBtn) submitBtn.disabled = true;

        const formData = new FormData(form);
        const payload = Object.fromEntries(formData.entries());
        payload.is_default = formData.get('is_default') === '1' || formData.get('is_default') === 'true' || formData.get('is_default') === 'on';
        Object.keys(payload).forEach(function (key) {
            if (payload[key] === '' && key !== 'is_default') payload[key] = null;
        });

        try {
            const createdRes = await window.OG.api.createAddress(payload);
            if (!createdRes.ok) throw new Error(responseMessage(createdRes, 'Gagal menyimpan alamat'));

            const created = createdRes.data && createdRes.data.data;
            const addrRes = await window.OG.api.addresses();
            addresses = addrRes.ok && addrRes.data ? (addrRes.data.data || []) : addresses;
            if (created && created.address_id) selectedAddressId = Number(created.address_id);
            renderCheckout();
        } catch (e) {
            if (addressError) {
                addressError.textContent = e.message || 'Gagal menyimpan alamat';
                addressError.style.display = 'block';
            }
            if (submitBtn) submitBtn.disabled = false;
        }
    }

    function wireCheckout(grandTotal) {
        // Wire address selection
        const addressSelect = document.getElementById('checkout-address');
        if (addressSelect) {
            addressSelect.addEventListener('change', function () {
                selectedAddressId = parseInt(this.value, 10);
            });
        }

        // Real cart quantity + remove controls
        document.querySelectorAll('.checkout-qty-minus').forEach(function (button) {
            button.addEventListener('click', function () {
                const row = button.closest('[data-cart-item-id]');
                const item = findCartItem(row && row.getAttribute('data-cart-item-id'));
                if (item) updateCheckoutQuantity(item.cart_item_id, Number(item.quantity || 1) - 1);
            });
        });
        document.querySelectorAll('.checkout-qty-plus').forEach(function (button) {
            button.addEventListener('click', function () {
                const row = button.closest('[data-cart-item-id]');
                const item = findCartItem(row && row.getAttribute('data-cart-item-id'));
                if (item) updateCheckoutQuantity(item.cart_item_id, Number(item.quantity || 1) + 1);
            });
        });
        document.querySelectorAll('.checkout-remove').forEach(function (button) {
            button.addEventListener('click', function () {
                const row = button.closest('[data-cart-item-id]');
                if (row) removeCheckoutItem(row.getAttribute('data-cart-item-id'));
            });
        });

        // Reusable address creation (saved to POST /api/v1/addresses)
        const checkoutAddressForm = document.getElementById('checkout-address-form');
        if (checkoutAddressForm) {
            checkoutAddressForm.addEventListener('submit', async function (event) {
                event.preventDefault();
                await createCheckoutAddress(checkoutAddressForm);
            });
        }

        // Wire checkout button
        const payBtn = document.getElementById('checkout-pay-btn');
        if (payBtn) {
            const savedPayButtonHtml = payBtn.innerHTML;
            payBtn.addEventListener('click', async function () {
                if (!selectedAddressId) {
                    showCheckoutError('Pilih alamat pengiriman terlebih dahulu');
                    return;
                }

                payBtn.disabled = true;
                payBtn.textContent = 'Memproses...';
                const checkoutError = document.getElementById('checkout-error');
                if (checkoutError) checkoutError.style.display = 'none';

                try {
                    // 1. Checkout → create order
                    const checkoutRes = await window.OG.api.checkout({
                        address_id: selectedAddressId,
                        customer_note: readCustomerNote(),
                    });

                    if (!checkoutRes.ok) {
                        throw new Error(responseMessage(checkoutRes, 'Checkout gagal'));
                    }

                    const checkoutWarnings = (checkoutRes.data && checkoutRes.data.warnings) || [];
                    if (checkoutWarnings.length && window.OG.dom && window.OG.dom.toast) {
                        window.OG.dom.toast('Sebagian produk dilewati + tetap di keranjang. ' + checkoutWarnings.join(' '), 'error');
                    }

                    const order = checkoutRes.data.data;
                    const orderId = order.order_id;
                    try { sessionStorage.removeItem('oldigoldi_customer_note'); } catch (e) { /* ignore */ }

                    // 2. Create payment (DOKU)
                    const payRes = await window.OG.api.createPayment(orderId, 'doku');
                    if (!payRes.ok) {
                        throw new Error(responseMessage(payRes, 'Pembuatan pembayaran gagal'));
                    }

                    const payment = payRes.data.data;
                    if (payment.payment_url) {
                        window.location.href = payment.payment_url;
                    } else {
                        if (window.OG.dom && window.OG.dom.toast) {
                            window.OG.dom.toast('Pesanan dibuat. Silakan selesaikan pembayaran.', 'success');
                        }
                        window.location.href = '/';
                    }
                } catch (e) {
                    console.error('Checkout error:', e);
                    showCheckoutError(e.message || 'Gagal memproses checkout');
                    payBtn.disabled = false;
                    payBtn.innerHTML = savedPayButtonHtml;
                }
            });
        }
    }

    // Shared drawer/cart mutations refresh this checkout cart too.
    window.addEventListener('cart:updated', function () {
        if (document.getElementById('checkout-pay-btn') || isRendered) loadData();
    });

    await loadData();
})();
</script>
@endpush

@endsection
