{{-- Keranjang (statis): dibuka lewat ?keranjang=1 atau ?keranjang=kosong --}}
{{-- [DEMO] Isi laci memakai $cartItems dari layout. Tombol - dan + belum berfungsi. Lihat INTEGRASI.md --}}
<a href="{{ $link() }}" class="cart-overlay" aria-label="Tutup keranjang" tabindex="-1"></a>
<aside class="cart-drawer" role="dialog" aria-modal="true" aria-labelledby="cart-title" aria-hidden="{{ $cartOpen ? 'false' : 'true' }}">
    <div class="cart-head">
        <h2 id="cart-title">Keranjang</h2>
        <a href="{{ $link() }}" class="cart-close" aria-label="Tutup keranjang">
            <svg viewBox="0 0 24 24" width="16" height="16"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </a>
    </div>

    @if (! $loggedIn)
        <div class="cart-empty">
            <h3>Login untuk menggunakan keranjang</h3>
            <p>Kamu harus login untuk mendapatkan akses lebih</p>
            <a href="{{ route('login') }}" class="cart-checkout">LOGIN</a>
        </div>
    @elseif (count($cartItems))
        <div class="cart-items">
            @foreach ($cartItems as $item)
                <div class="cart-item">
                    <div class="cart-thumb">
                        <svg viewBox="0 0 24 24"><path d="M6 8h12l1 13H5L6 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
                    </div>
                    <div class="cart-info">
                        <small>{{ $item['cat'] }}</small>
                        <h3>{{ $item['name'] }}</h3>
                        <p class="cart-price">Rp {{ number_format($item['price'], 0, ',', '.') }}</p>
                        <div class="qty">
                            <button type="button" aria-label="Kurangi jumlah">&minus;</button>
                            <span>{{ $item['qty'] }}</span>
                            <button type="button" aria-label="Tambah jumlah">+</button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="cart-foot">
            <div class="cart-row"><span>Subtotal</span><span>Rp {{ number_format($cartTotal, 0, ',', '.') }}</span></div>
            <div class="cart-row cart-total"><span>Total</span><strong>Rp {{ number_format($cartTotal, 0, ',', '.') }}</strong></div>
            <a href="{{ route('akun.checkout') }}" class="cart-checkout">Lanjut ke checkout
                <svg viewBox="0 0 24 24" width="16" height="16"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        </div>
    @else
        <div class="cart-empty">
            <div class="cart-empty-icon">
                <svg viewBox="0 0 24 24" width="28" height="28"><path d="M6 8h12l1 13H5L6 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
            </div>
            <h3>Keranjangmu masih kosong</h3>
            <p>Temukan perangkat bekas berkualitas di OLDI.</p>
            <a href="{{ route('explore') }}" class="cart-checkout">Mulai belanja</a>
        </div>
    @endif
</aside>