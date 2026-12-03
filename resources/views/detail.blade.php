@extends('layouts.app')

@section('title', 'Produk | OLDI.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/detail.css') }}">
@endpush

@section('content')
<section class="detail">
    <a href="{{ url('/explore') }}" class="back-link">
        <svg viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
        Kembali ke explore
    </a>

    <div class="detail-grid" id="detail-container">
    </div>
</section>

@push('scripts')
<script>
// Detail page — fetch single product from API and render
(async function () {
    const productId = {{ $product_id ?? 'null' }};
    const container = document.getElementById('detail-container');

    if (!productId) {
        container.innerHTML = '<p>Produk tidak ditemukan.</p>';
        return;
    }

    try {
        const res = await window.OG.api.product(productId);
        if (!res.ok || !res.data) throw new Error('Failed to load product');

        const p = res.data.data || res.data;
        if (!p) throw new Error('Product data missing');

        const category = p.category ? p.category.category_name : 'Elektronik';
        const price = Number(p.price || 0);
        const stock = Number(p.stock || 0);
        const ready = stock > 0;
        const discount = p.old_price ? Math.round((1 - price / p.old_price) * 100) : 0;
        const primary = (p.images && p.images.find(img => img.is_primary)) || p.primary_image;
        const mainImage = primary ? primary.image_url : '';
        const waText = encodeURIComponent('Halo OLDI, saya tertarik dengan ' + p.product_name);

        document.title = p.product_name + ' | OLDI.';

        container.innerHTML = `
            <a href="${{ url('/explore') }}" class="back-link">
                <svg viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
                Kembali ke explore
            </a>

            <div class="detail-grid">
                <div class="gallery">
                    <div class="thumbs" id="detail-thumbs">
                    </div>
                    <div class="gallery-main" id="detail-gallery-main">
                        ${mainImage
                            ? '<img src="' + mainImage + '" alt="' + p.product_name + '" style="width:100%;height:100%;object-fit:cover;">'
                            : '<div class="ph"><svg viewBox="0 0 24 24" width="96" height="96"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/></svg></div>'
                        }
                    </div>
                </div>

                <div class="detail-info">
                    <p class="detail-eyebrow">${category} / Bekas terverifikasi</p>
                    <h1>${p.product_name}</h1>

                    <div class="detail-rating">
                        <div class="seller-contact">
                            <span>Hubungi penjual</span>
                            <a href="https://wa.me/6281234567890?text=${waText}" target="_blank" rel="noopener" class="contact-icon" data-tip="Chat WhatsApp" aria-label="Chat penjual lewat WhatsApp">
                                <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true">
                                    <path fill="#25d366" d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                                    <path fill="#fff" transform="translate(6.2 6.2) scale(.48)" d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                </svg>
                            </a>
                        </div>
                    </div>

                    <div class="detail-price">
                        <span class="price">${window.OG.api.formatRp ? window.OG.api.formatRp(price) : 'Rp ' + price}</span>
                        ${discount > 0 ? '<span class="price-old">Rp ' + (price / (1 - discount / 100)).toLocaleString('id-ID') + '</span><span class="discount">- ' + discount + '%</span>' : ''}
                    </div>
                    <span class="status ${ready ? 'ok' : 'no'}">${ready ? 'Tersedia' : 'Tidak tersedia'}</span>

                    <p class="detail-desc">${p.product_description || 'Tidak ada deskripsi tersedia.'}</p>

                    <div class="opt-head">
                        <span>Pilih perlindungan</span>
                        <a href="#">Detail garansi</a>
                    </div>
                    <div class="opts">
                        <span class="opt active">90 hari</span>
                        <span class="opt">6 bulan</span>
                        <span class="opt">12 bulan</span>
                        <span class="opt">Tanpa garansi</span>
                    </div>

                    <div class="detail-actions">
                        <button type="button" class="detail-add" id="detail-add-to-cart" ${ready ? '' : 'disabled'}>
                            ${ready ? 'Tambah ke keranjang' : 'Tidak tersedia'}
                            <svg viewBox="0 0 24 24"><path d="M6 8h12l1 13H5L6 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
                        </button>
                        <button type="button" class="fav-btn" aria-label="Simpan ke favorit">
                            <svg viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/></svg>
                        </button>
                    </div>

                    <div class="perks">
                        <div class="perk">
                            <svg viewBox="0 0 24 24"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                            <div><strong>Pengiriman cepat</strong><span>Estimasi 2&ndash;4 hari</span></div>
                        </div>
                        <div class="perk">
                            <svg viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                            <div><strong>Garansi OLDI</strong><span>90 hari perlindungan</span></div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Populate thumbnails
        const thumbs = document.getElementById('detail-thumbs');
        const galleryMain = document.getElementById('detail-gallery-main');
        const images = (p.images && p.images.length) ? p.images : [];

        if (images.length) {
            images.forEach(function (img, idx) {
                const thumb = document.createElement('div');
                thumb.className = 'thumb' + (idx === 0 ? ' active' : '');
                thumb.innerHTML = '<img src="' + img.image_url + '" alt="Thumbnail ' + (idx + 1) + '" style="width:100%;height:100%;object-fit:cover;">';
                thumb.addEventListener('click', function () {
                    document.querySelectorAll('#detail-thumbs .thumb').forEach(t => t.classList.remove('active'));
                    thumb.classList.add('active');
                    galleryMain.innerHTML = '<img src="' + img.image_url + '" alt="' + p.product_name + '" style="width:100%;height:100%;object-fit:cover;">';
                });
                thumbs.appendChild(thumb);
            });
        } else {
            thumbs.innerHTML = '<div class="thumb active"><span class="ph"><svg viewBox="0 0 24 24" width="28" height="28"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/></svg></span></div>';
        }

        // Wire add-to-cart
        const addBtn = document.getElementById('detail-add-to-cart');
        if (addBtn && ready) {
            addBtn.addEventListener('click', async function () {
                const token = localStorage.getItem('oldigoldi_token');
                if (!token) {
                    window.location.href = '/login';
                    return;
                }
                try {
                    const res = await window.OG.api.addToCart(p.product_id, 1);
                    if (res.ok) {
                        window.OG.dom.toast('Produk ditambahkan ke keranjang', 'success');
                    } else {
                        window.OG.dom.toast(res.data?.message || 'Gagal menambahkan ke keranjang', 'error');
                    }
                } catch (e) {
                    window.OG.dom.toast('Gagal menambahkan ke keranjang', 'error');
                }
            });
        }

    } catch (e) {
        console.error('Detail product load error:', e);
        container.innerHTML = '<p>Gagal memuat detail produk. Coba lagi nanti.</p>';
    }
})();
</script>
@endpush

@endsection