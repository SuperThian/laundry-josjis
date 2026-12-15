<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\Site\AvailabilityController;
use App\Http\Controllers\Site\CartController;
use App\Http\Controllers\Site\CatalogController;
use App\Http\Controllers\Site\CheckoutController;
use App\Http\Controllers\Site\ComplaintController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\TrackingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/layanan', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/layanan/{service:slug}', [CatalogController::class, 'show'])->name('catalog.show');

Route::get('/availability/slots', [AvailabilityController::class, 'slots'])->middleware('throttle:60,1,availability_slots')->name('availability.slots');
Route::get('/availability', [AvailabilityController::class, 'check'])->middleware('throttle:60,1,availability_check')->name('availability.check');

Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
Route::post('/keranjang', [CartController::class, 'add'])->middleware('throttle:30,1,cart_add')->name('cart.add');
Route::put('/keranjang/jadwal', [CartController::class, 'arrival'])->name('cart.arrival');
Route::put('/keranjang/{variant}', [CartController::class, 'update'])->whereNumber('variant')->name('cart.update');
Route::delete('/keranjang/{variant}', [CartController::class, 'remove'])->whereNumber('variant')->name('cart.remove');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1,checkout_store')->name('checkout.store');
Route::get('/booking/{token}', [CheckoutController::class, 'success'])->name('booking.success');

Route::get('/lacak', [TrackingController::class, 'lookup'])->name('tracking.lookup');
Route::post('/lacak', [TrackingController::class, 'find'])->middleware('throttle:10,1,tracking_find')->name('tracking.find');
Route::get('/t/{token}', [TrackingController::class, 'show'])->name('tracking.show');
Route::post('/t/{token}/batal', [TrackingController::class, 'cancel'])->middleware('throttle:10,1,tracking_cancel')->name('tracking.cancel');
Route::post('/t/{token}/setujui', [TrackingController::class, 'approve'])->middleware('throttle:10,1,tracking_approve')->name('tracking.approve');
Route::post('/t/{token}/bayar', [TrackingController::class, 'pay'])->middleware('throttle:10,1,tracking_pay')->name('tracking.pay');
Route::post('/t/{token}/komplain', [ComplaintController::class, 'storeForOrder'])->middleware('throttle:5,1,tracking_complaint')->name('tracking.complaint');
Route::get('/invoice/{token}', [TrackingController::class, 'invoice'])->name('invoice.show');

Route::get('/kontak', [PageController::class, 'contact'])->name('pages.contact');
Route::post('/kontak', [ComplaintController::class, 'store'])->middleware('throttle:5,1,complaints_store')->name('complaints.store');

Route::post('/midtrans/notification', [MidtransController::class, 'notification'])->name('midtrans.notification');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:5,1,login_store')->name('login.store');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:5,1,register_store')->name('register.store');
    Route::get('/lupa-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/lupa-password', [AuthController::class, 'sendReset'])->middleware('throttle:5,1,password_email')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:5,1,password_update')->name('password.update');
});
Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->prefix('akun')->name('account.')->group(function () {
    Route::get('/profil', [AccountController::class, 'profile'])->name('profile');
    Route::put('/profil', [AccountController::class, 'updateProfile'])->name('profile');
    Route::put('/password', [AccountController::class, 'updatePassword'])->name('password');
    Route::get('/pesanan', [AccountController::class, 'orders'])->name('orders.index');
    Route::get('/pesanan/{order:tracking_token}', [AccountController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order:tracking_token}/batal', [AccountController::class, 'cancel'])->name('orders.cancel');
    Route::post('/klaim', [AccountController::class, 'claim'])->middleware('throttle:5,1,claim')->name('claim');
});
