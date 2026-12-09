<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
 Daftar halaman OLDI.

 Halaman dibagi DUA kelompok. Di Blade panggil lewat route('nama').

 A. BELUM LOGIN (bisa dibuka siapa saja)
   home                 /                      Beranda
   explore              /explore               Daftar produk
   detail               /detail/{product}      Detail produk
   login                /login                 Masuk
   register             /register              Daftar akun
   whatsapp             /whatsapp              Langsung ke WhatsApp penjual

 B. SUDAH PUNYA AKUN (nanti wajib login)
   akun.profil          /akun                  Tampilan sudah login (tujuan setelah login berhasil)
   akun.menu            /akun/menu             Menu profil di navbar terbuka   (layout)
   akun.settings        /akun/settings         Jendela Settings                (layout)
   akun.keranjang       /akun/keranjang        Laci keranjang                  (layout)
   akun.tracking        /akun/tracking         Daftar pengiriman
   akun.tracking.detail /akun/tracking/detail  Progres satu pesanan
   akun.checkout        /checkout              Checkout
   akun.logout          /akun/logout           Keluar

 "(layout)" = bukan halaman sendiri; jendela/menu/laci yang terbuka di atas
 halaman tempat pengguna berada.
*/

/* A. BELUM LOGIN */

Route::get('/', function () {
    return view('home');
})->name('home');

Route::get('/explore', function () {
    return view('explore');
})->name('explore');

Route::get('/about', function () {
    return view('about');
})->name('about');

// /detail tanpa id dialihkan ke daftar produk
Route::get('/detail', function () {
    return redirect()->route('explore');
})->name('detail.index');

Route::get('/detail/{product}', function ($product) {
    return view('detail', ['product_id' => $product]);
})->name('detail');

Route::get('/login', function () {
    return view('login');
})/* ->middleware('guest') */->name('login');

Route::get('/register', function () {
    return view('register');
})/* ->middleware('guest') */->name('register');

// WhatsApp penjual.
Route::get('/whatsapp', function (Request $request) {
    $number = preg_replace('/\D+/', '', (string) config('services.tracking.origin.contact_phone')) ?? '';
    if (str_starts_with($number, '0')) {
        $number = '62'.substr($number, 1);
    }

    $text = $request->query('text', 'Halo OLDI, saya ingin bertanya.');

    return redirect()->away('https://wa.me/'.$number.'?text='.rawurlencode($text));
})->name('whatsapp');

/* B. SUDAH PUNYA AKUN */

// Kembali ke halaman asal dan buka bagian akun/cart yang diminta.
$kembaliKe = function (Request $request, array $params = []) {
    $back = url()->previous(route('home'));

    if (parse_url($back, PHP_URL_HOST) !== $request->getHost()) {
        $back = route('home');
    }
    if (in_array(parse_url($back, PHP_URL_PATH), ['/login', '/register'], true)) {
        $back = route('home');
    }

    $back = strtok($back, '?');

    return redirect($params ? $back . '?' . http_build_query($params) : $back);
};

Route::prefix('akun')->name('akun.')->group(function () use ($kembaliKe) {

    Route::get('/', function (Request $request) use ($kembaliKe) {
        return $kembaliKe($request);
    })->name('profil');

    // (layout) Menu profil terbuka
    Route::get('/menu', function (Request $request) use ($kembaliKe) {
        return $kembaliKe($request, ['menu' => 1]);
    })->name('menu');

    // (layout) Jendela Settings
    Route::get('/settings', function (Request $request) use ($kembaliKe) {
        return $kembaliKe($request, ['settings' => 1]);
    })->name('settings');

    // (layout) Laci keranjang. Kalau belum login, laci menampilkan ajakan login.
    Route::get('/keranjang', function (Request $request) use ($kembaliKe) {
        return $kembaliKe($request, ['keranjang' => 1]);
    })->name('keranjang');

    Route::get('/tracking', function () {
        return view('tracking');
    })->name('tracking');

    Route::get('/tracking/detail', function () {
        return view('tracking-detail');
    })->name('tracking.detail');

    Route::get('/logout', function (Request $request) {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(route('home'));
    })->name('logout');
});

// Checkout juga butuh akun.
Route::get('/checkout', function () {
    return view('checkout');
})->name('akun.checkout');

//  Admin
Route::prefix('admin')->name('admin.')->middleware(['web', 'admin'])->group(function () {
    Route::view('/', 'admin.dashboard')->name('dashboard');
    Route::view('/produk', 'admin.products.index')->name('products');
    Route::view('/produk/tambah', 'admin.products.form', ['productId' => null])->name('products.create');
    Route::get('/produk/{product}/edit', fn (string $product) => view('admin.products.form', ['productId' => $product]))->name('products.edit');
    Route::view('/kategori', 'admin.categories')->name('categories');
    Route::view('/users', 'admin.users')->name('users');
    Route::view('/pesanan', 'admin.orders')->name('orders');
    Route::get('/pesanan/{order}', fn (string $order) => view('admin.order-detail', ['order' => $order]))->name('orders.detail');
});
// Payment gateway return pages (server-side handoff from sandbox)
Route::get('/payment/return', function () {
    return response('Payment return received. You may close this window.', 200);
})->name('payment.return');

Route::get('/payment/finish', function () {
    return response('Payment finished. You may close this window.', 200);
})->name('payment.finish');

Route::get('/payment/cancel', function () {
    return response('Payment cancelled.', 200);
})->name('payment.cancel');
