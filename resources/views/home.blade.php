@extends('layouts.app')

@section('title', 'OLDI. | Teknologi Bekas Berkualitas')

@section('content')


<section class="hero">
    <div class="hero-text">
        <span class="pill-dot">Teknologi layak pakai</span>
        <h1>Teknologi hebat, <span class="accent">harga bersahabat.</span></h1>
        <p>Elektronik bekas berkualitas yang telah diperiksa teknisi. Lebih hemat untukmu, lebih baik untuk bumi.</p>
        <div class="hero-actions">
            <a href="{{ url('/explore') }}" class="btn btn-white">Cari perangkat
                <svg viewBox="0 0 24 24" width="18" height="18"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
            <a href="{{ route('explore') }}" class="btn btn-ghost">Lihat bestseller</a>
        </div>
    </div>
    <div class="hero-media">
        <div class="glass-card">
            <div>
                <small>Pilihan teknisi</small>
                <strong>Laptop &amp; kamera terkurasi</strong>
                <span>Diuji, dibersihkan, siap dipakai.</span>
            </div>
            <a href="{{ url('/explore') }}" class="arrow" aria-label="Lihat koleksi">
                <svg viewBox="0 0 24 24" width="18" height="18"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        </div>
    </div>
</section>

<section class="products">
    <div class="section-head">
        <div>
            <p class="eyebrow">Pilihan teknisi minggu ini</p>
            <h2>Secondhand, first choice.</h2>
        </div>
        <a href="{{ url('/explore') }}" class="link-arrow">Lihat semua
            <svg viewBox="0 0 24 24" width="18" height="18"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
    </div>

    <div class="product-grid" id="home-product-grid">
    </div>
</section>

<section class="contacts">
    <div class="contacts-box">
        <h2>Our Contacts</h2>
        <p>Hubungi kami</p>

        <div class="contact-grid">
            <a href="{{ route('whatsapp') }}" target="_blank" rel="noopener" class="contact-card">
                <div class="logo-box wa">
                    <svg viewBox="0 0 24 24" width="96" height="96" aria-hidden="true">
                        <path fill="#25d366" d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                        <path fill="#fff" transform="translate(6.2 6.2) scale(.48)" d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                    </svg>
                </div>
                <h3>WhatsApp</h3>
            </a>
        </div>
    </div>
</section>

@push('scripts')
<script>
// Fetch featured products from the API and render the home product grid
(async function () {
    try {
        const res = await window.OG.api.products({ per_page: 8, in_stock: 'true', product_status: 'active' });
        if (!res.ok || !res.data) throw new Error('Failed to load products');

        // Laravel paginated response wraps items in res.data.data
        const products = res.data.data || [];

        const grid = document.getElementById('home-product-grid');
        if (!grid) return;

        grid.innerHTML = '';

        products.forEach(function (p) {
            const category = p.category ? p.category.category_name : 'Elektronik';
            const price = Number(p.price || 0);
            const stock = Number(p.stock || 0);
            const ready = stock > 0 && p.product_status === 'active';
            const badge = p.condition_grade ? p.condition_grade.replace(/_/g, ' ') : '';
            const oldPrice = Number(p.old_price || 0);
            const discount = oldPrice > price ? Math.round((1 - price / oldPrice) * 100) : 0;
            const images = Array.isArray(p.images) ? p.images : [];
            const primary = images.find(img => img.is_primary) || images[0] || p.primary_image;
            const imageUrl = primary ? primary.image_url : '';

            const article = document.createElement('article');
            article.className = 'product-card';
            article.innerHTML = `
                <div class="product-photo">
                    ${imageUrl ? `<img src="${imageUrl}" alt="${p.product_name}" style="width:100%;height:100%;object-fit:cover;">` : `<svg class="product-photo-placeholder" viewBox="0 0 24 24" width="36" height="36" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M2 20h20"/><circle cx="8" cy="9" r="1.5"/><path d="m5 14 4-3 4 3 2-2 4 3"/></svg>`}
                    <a href="/detail/${p.product_id}" class="add-cart" ${ready ? '' : 'aria-disabled="true"'}>
                        ${ready ? 'Lihat detail' : 'Tidak tersedia'}
                    </a>
                </div>
                <div class="product-body">
                    <div class="product-meta">
                        <span class="cat">${category}</span>
                    </div>
                    <h3><a href="/detail/${p.product_id}">${p.product_name}</a></h3>
                    <div class="price-row">
                        <span class="price">${window.OG.api.formatRp ? window.OG.api.formatRp(price) : 'Rp ' + price}</span>
                        ${discount > 0 ? '<span class="price-old">Rp ' + oldPrice.toLocaleString('id-ID') + '</span><span class="discount">-' + discount + '%</span>' : ''}
                    </div>
                    <span class="status ${ready ? 'ok' : 'no'}">${ready ? 'Tersedia' : 'Tidak tersedia'}</span>
                </div>
            `;

            // Card links to product detail (/detail/{id}); cart lives on the detail page.

            grid.appendChild(article);
        });
    } catch (e) {
        console.error('Home products load error:', e);
        const grid = document.getElementById('home-product-grid');
        if (grid) grid.innerHTML = '<p>Gagal memuat produk. Coba lagi nanti.</p>';
    }
})();
</script>
@endpush

@endsection