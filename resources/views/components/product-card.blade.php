@props(['product'])
@php
    $discount = $product['old'] > $product['price']
        ? round((1 - $product['price'] / $product['old']) * 100)
        : 0;
@endphp
<article class="product-card">
    <div class="product-photo">
        <button type="button" class="add-cart"
            data-id="{{ \Illuminate\Support\Str::slug($product['name']) }}"
            data-name="{{ $product['name'] }}"
            data-cat="{{ $product['cat'] }}"
            data-price="{{ $product['price'] }}"
            {{ $product['ready'] ? '' : 'disabled' }}>
            {{ $product['ready'] ? 'Tambah ke keranjang' : 'Tidak tersedia' }}
        </button>
    </div>
    <div class="product-body">
        <div class="product-meta">
            <span class="cat">{{ $product['cat'] }}</span>
        </div>
        <h3>{{ $product['name'] }}</h3>
        <div class="price-row">
            <span class="price">Rp {{ number_format($product['price'], 0, ',', '.') }}</span>
            @if ($discount > 0)
                <span class="price-old">Rp {{ number_format($product['old'], 0, ',', '.') }}</span>
                <span class="discount">-{{ $discount }}%</span>
            @endif
        </div>
        <span class="status {{ $product['ready'] ? 'ok' : 'no' }}">{{ $product['ready'] ? 'Tersedia' : 'Tidak tersedia' }}</span>
    </div>
</article>