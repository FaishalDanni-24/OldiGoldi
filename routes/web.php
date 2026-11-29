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
    return view('detail');
});

Route::get('/checkout', function () {
    return view('checkout');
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
