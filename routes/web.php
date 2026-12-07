<?php

use Illuminate\Support\Facades\Route;

Route::get('/register', function () {
    return view('register');
});

Route::get('/login', function () {
    return view('login');
});

Route::get('/explore', function () {
    return view('explore');
});

Route::get('/', function () {
    return view('home');
});

Route::get('/detail', function () {
    return redirect('/explore');
});

Route::get('/detail/{product}', function ($product) {
    return view('detail', ['product_id' => $product]);
});

Route::get('/checkout', function () {
    return view('checkout');
});

Route::get('/tracking', function () {
    return view('tracking');
});

Route::get('/tracking/detail', function () {
    return view('tracking-detail');
});

Route::prefix('admin')->name('admin.')->middleware(['web', 'admin'])->group(function () {
    Route::view('/', 'admin.dashboard')->name('dashboard');
    Route::view('/produk', 'admin.products.index')->name('products');
    Route::view('/produk/tambah', 'admin.products.form')->name('products.create');
    Route::view('/cek-tes', 'admin.inspections')->name('inspections');
    Route::view('/pesanan', 'admin.orders')->name('orders');
    Route::view('/pengaturan', 'admin.settings')->name('settings');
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
