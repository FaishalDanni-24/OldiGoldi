{{-- Keranjang: dihydrate dari GET /api/v1/cart. --}}
<a href="{{ $link() }}" class="cart-overlay" id="cart-overlay" aria-label="Tutup keranjang" tabindex="-1"></a>
<aside class="cart-drawer" role="dialog" aria-modal="true" aria-labelledby="cart-title" id="cart-drawer" aria-hidden="{{ $cartOpen ? 'false' : 'true' }}">
    <div class="cart-head">
        <h2 id="cart-title">Keranjang</h2>
        <a href="{{ $link() }}" class="cart-close" id="cart-close" aria-label="Tutup keranjang">
            <svg viewBox="0 0 24 24" width="16" height="16"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </a>
    </div>

    <div id="cart-drawer-body">
        <div class="cart-empty">
            <h3>Keranjangmu masih kosong</h3>
            <p>Temukan perangkat bekas berkualitas di OLDI.</p>
            <a href="{{ route('explore') }}" class="cart-checkout">Mulai belanja</a>
        </div>
    </div>
</aside>
