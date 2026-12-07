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
// Checkout page — fetch cart + addresses from API, handle checkout + payment
(async function () {
    const container = document.getElementById('checkout-container');

    // Require authentication
    const token = localStorage.getItem('oldigoldi_token');
    if (!token) {
        container.innerHTML = `
            <div class="co-card">
                <div class="co-card-head"><h2>Login diperlukan</h2></div>
                <p>Anda harus login untuk melanjutkan checkout.</p>
                <a href="/login" class="co-pay">Masuk</a>
            </div>
        `;
        return;
    }

    let cart = null;
    let addresses = [];
    let selectedAddressId = null;

    function formatRp(n) {
        if (n == null) return 'Rp 0';
        return 'Rp ' + Number(n).toLocaleString('id-ID');
    }

    async function loadData() {
        try {
            const [cartRes, addrRes] = await Promise.all([
                window.OG.api.cart(),
                window.OG.api.addresses(),
            ]);

            if (!cartRes.ok || !cartRes.data) throw new Error('Failed to load cart');
            cart = cartRes.data.data;

            if (addrRes.ok && addrRes.data) {
                addresses = addrRes.data.data || [];
            }

            if (!cart || !cart.items || cart.items.length === 0) {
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
        const subtotal = items.reduce((sum, it) => sum + (Number(it.product.price || 0) * it.quantity), 0);
        const fees = [
            { label: 'Ongkos pengiriman', amount: 0 },
            { label: 'Inspeksi 30+ titik', amount: 49000 },
            { label: 'Perbaikan & rekondisi barang bekas', amount: 85000 },
            { label: 'Proteksi kemasan', amount: 19000 },
        ];
        const feeTotal = fees.reduce((sum, f) => sum + f.amount, 0);
        const grandTotal = subtotal + feeTotal;
        const units = items.reduce((sum, it) => sum + it.quantity, 0);

        const addressOptions = addresses.map(function (a) {
            return '<option value="' + a.address_id + '">' +
                (a.address_label ? a.address_label + ' - ' : '') +
                a.recipient_name + ', ' + a.address_line + ', ' + a.city + '</option>';
        }).join('');

        const hasAddress = addresses.length > 0;
        selectedAddressId = hasAddress ? addresses[0].address_id : null;

        container.innerHTML = `
            <div class="co-main">
                <section class="co-card">
                    <div class="co-card-head line">
                        <h2 class="co-title">Pesanan Pilihan</h2>
                        <span class="co-tag">OLDI Checked</span>
                    </div>
                    ${items.map(function (it) {
                        const p = it.product || {};
                        const img = (p.images && p.images.find(i => i.is_primary)) || p.primary_image;
                        const imageUrl = img ? img.image_url : '';
                        const price = Number(p.price || 0);
                        return `
                        <div class="co-item">
                            <div class="co-thumb">
                                ${imageUrl ? '<img src="' + imageUrl + '" alt="' + p.product_name + '" style="width:100%;height:100%;object-fit:cover;">' :
                                 '<svg viewBox="0 0 24 24" width="30" height="30"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/></svg>'}
                            </div>
                            <div class="co-item-info">
                                <small>${p.category ? p.category.category_name : 'Elektronik'}</small>
                                <h3>${p.product_name}</h3>
                                <p>${it.quantity} unit × ${formatRp(price)}</p>
                            </div>
                            <strong class="co-item-price">${formatRp(price * it.quantity)}</strong>
                        </div>`;
                    }).join('')}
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
                        : '<p class="co-note">Belum ada alamat pengiriman. Silakan tambah alamat di <a href="/login">Profile Settings</a>.</p>'
                    }
                </section>

                <section class="co-card co-method">
                    <div class="co-method-head"><h2>Metode pembayaran</h2></div>
                    <div class="co-options">
                        <div class="co-option active" data-method="virtual_account">
                            <span class="co-radio"></span>
                            <div><strong>Virtual account</strong><small>BCA, Mandiri, BNI, BRI</small></div>
                        </div>
                        <div class="co-option" data-method="ewallet">
                            <span class="co-radio"></span>
                            <div><strong>E-wallet</strong><small>GoPay, OVO, DANA, ShopeePay</small></div>
                        </div>
                        <div class="co-option" data-method="card">
                            <span class="co-radio"></span>
                            <div><strong>Kartu debit / kredit</strong><small>Visa dan Mastercard</small></div>
                        </div>
                    </div>
                </section>
            </div>

            <aside class="co-summary">
                <div class="co-total-top">
                    <p class="co-eyebrow">Total pembayaran</p>
                    <p class="co-amount" id="checkout-total">${formatRp(grandTotal)}</p>
                    <p class="co-sub">Sudah termasuk seluruh layanan OLDI</p>
                </div>

                <div class="co-summary-body">
                    <h3>Rincian biaya</h3>
                    <div class="co-rows">
                        <div class="co-row"><span>Harga barang (${units} unit)</span><strong>${formatRp(subtotal)}</strong></div>
                        ${fees.map(function (f) {
                            return '<div class="co-row"><span>' + f.label + '</span><strong>' + (f.amount > 0 ? formatRp(f.amount) : 'Gratis') + '</strong></div>';
                        }).join('')}
                    </div>

                    <div class="co-extra">
                        <h4>Rincian tambahan</h4>
                        <p class="co-extra-label">Garansi</p>
                        <div class="co-warranty">
                            <span class="co-wopt active">90 hari</span>
                            <span class="co-wopt">60 hari</span>
                            <span class="co-wopt">30 hari</span>
                            <span class="co-wopt">Tanpa garansi</span>
                        </div>
                    </div>

                    <div class="co-total-row">
                        <span>Total</span>
                        <strong>${formatRp(grandTotal)}</strong>
                    </div>

                    <button type="button" class="co-pay" id="checkout-pay-btn" ${!hasAddress ? 'disabled' : ''}>
                        Bayar ${formatRp(grandTotal)}
                        <svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </button>
                    ${!hasAddress ? '<p class="co-warn">Pilih alamat pengiriman sebelum membayar.</p>' : ''}
                </div>
            </aside>
        `;

        // Wire address selection
        const addressSelect = document.getElementById('checkout-address');
        if (addressSelect) {
            addressSelect.addEventListener('change', function () {
                selectedAddressId = parseInt(this.value, 10);
            });
        }

        // Wire payment method selection
        document.querySelectorAll('.co-option').forEach(function (opt) {
            opt.addEventListener('click', function () {
                document.querySelectorAll('.co-option').forEach(o => o.classList.remove('active'));
                opt.classList.add('active');
            });
        });

        // Wire checkout button
        const payBtn = document.getElementById('checkout-pay-btn');
        if (payBtn && hasAddress) {
            payBtn.addEventListener('click', async function () {
                if (!selectedAddressId) {
                    window.OG.dom.toast('Pilih alamat pengiriman terlebih dahulu', 'error');
                    return;
                }

                payBtn.disabled = true;
                payBtn.textContent = 'Memproses...';

                try {
                    // 1. Checkout → create order
                    const checkoutRes = await window.OG.api.checkout({
                        address_id: selectedAddressId,
                        shipping_cost: 0,
                        discount_amount: 0,
                        recipient_name: '',
                        recipient_phone: '',
                        shipping_address_line: '',
                        shipping_city: '',
                        shipping_province: '',
                        customer_note: '',
                    });

                    if (!checkoutRes.ok) {
                        throw new Error(checkoutRes.data?.message || 'Checkout gagal');
                    }

                    const order = checkoutRes.data.data;
                    const orderId = order.order_id;

                    // 2. Create payment (DOKU)
                    const payRes = await window.OG.api.createPayment(orderId, 'doku');
                    if (!payRes.ok) {
                        throw new Error(payRes.data?.message || 'Pembuatan pembayaran gagal');
                    }

                    const payment = payRes.data.data;
                    if (payment.payment_url) {
                        window.location.href = payment.payment_url;
                    } else {
                        window.OG.dom.toast('Pesanan dibuat. Silakan selesaikan pembayaran.', 'success');
                        window.location.href = '/';
                    }
                } catch (e) {
                    console.error('Checkout error:', e);
                    window.OG.dom.toast(e.message || 'Gagal memproses checkout', 'error');
                    payBtn.disabled = false;
                    payBtn.textContent = 'Bayar ' + formatRp(grandTotal);
                }
            });
        }
    }

    loadData();
})();
</script>
@endpush

@endsection