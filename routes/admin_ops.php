<?php

use App\Http\Controllers\Admin\Ops as O;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'staff'])->group(function () {
    // Booking
    Route::middleware('permission:bookings.manage')->prefix('booking')->name('bookings.')->group(function () {
        Route::get('/', [O\BookingController::class, 'index'])->name('index');
        Route::get('slots', [O\BookingController::class, 'slots'])->name('slots');
        Route::get('{order}', [O\BookingController::class, 'show'])->name('show');
        Route::post('{order}/konfirmasi', [O\BookingController::class, 'confirm'])->name('confirm');
        Route::post('{order}/terima', [O\BookingController::class, 'receive'])->name('receive');
        Route::post('{order}/jadwal', [O\BookingController::class, 'reschedule'])->name('reschedule');
        Route::post('{order}/no-show', [O\BookingController::class, 'noShow'])->name('no-show');
        Route::post('{order}/batal', [O\BookingController::class, 'cancel'])->name('cancel');
        Route::post('{order}/paket/{item}', [O\BookingController::class, 'variant'])->name('variant');
    });

    // Pemesanan
    Route::middleware('permission:orders.view')->prefix('pemesanan')->name('orders.')->group(function () {
        Route::get('/', [O\OrderController::class, 'index'])->name('index');
        Route::get('{order}', [O\OrderController::class, 'show'])->name('show')->whereNumber('order');
        Route::get('{order}/nota', [O\PrintController::class, 'nota'])->name('nota')->whereNumber('order');
        Route::get('{order}/label', [O\PrintController::class, 'label'])->name('label')->whereNumber('order');
    });
    Route::middleware('permission:orders.manage')->prefix('pemesanan')->name('orders.')->group(function () {
        Route::post('{order}/timbang', [O\OrderController::class, 'weigh'])->name('weigh');
        Route::post('{order}/setujui', [O\OrderController::class, 'approve'])->name('approve');
        Route::post('{order}/paket/{item}', [O\OrderController::class, 'variant'])->name('variant');
        Route::post('{order}/termin', [O\OrderController::class, 'term'])->name('term');
        Route::post('{order}/batal', [O\OrderController::class, 'cancel'])->name('cancel');
    });
    Route::post('pemesanan/{order}/bayar', [O\OrderController::class, 'pay'])->name('orders.pay')->middleware('permission:payments.record');

    // Kasir / POS
    Route::middleware('permission:pos.use')->prefix('kasir')->name('pos')->group(function () {
        Route::get('/', [O\PosController::class, 'index'])->name('');
        Route::get('cari', [O\PosController::class, 'lookup'])->name('.lookup')->middleware('throttle:60,1');
        Route::get('pelanggan', [O\PosController::class, 'customers'])->name('.customers')->middleware('throttle:60,1');
        Route::post('/', [O\PosController::class, 'store'])->name('.store');
    });

    // Produksi
    Route::middleware('permission:production.manage')->prefix('produksi')->name('production.')->group(function () {
        Route::get('/', [O\ProductionController::class, 'index'])->name('index');
        Route::post('{order}/mulai', [O\ProductionController::class, 'start'])->name('start');
        Route::post('item/{item}/tahap', [O\ProductionController::class, 'step'])->name('step');
    });

    // Siap diambil
    Route::middleware('permission:pickup.manage')->prefix('pengambilan')->name('pickup.')->group(function () {
        Route::get('/', [O\PickupController::class, 'index'])->name('index');
        Route::post('{order}/serahkan', [O\PickupController::class, 'handOver'])->name('handover');
    });

    // Komplain
    Route::middleware('permission:complaints.manage')->prefix('komplain')->name('complaints.')->group(function () {
        Route::get('/', [O\ComplaintController::class, 'index'])->name('index');
        Route::get('{complaint}', [O\ComplaintController::class, 'show'])->name('show');
        Route::put('{complaint}', [O\ComplaintController::class, 'update'])->name('update');
        Route::post('{complaint}/batalkan-pesanan', [O\ComplaintController::class, 'cancelOrder'])->name('cancel-order');
    });

    // Pembatalan & Refund
    Route::middleware('permission:refunds.request')->prefix('refund')->name('refunds.')->group(function () {
        Route::get('/', [O\RefundController::class, 'index'])->name('index');
        Route::get('{refund}', [O\RefundController::class, 'show'])->name('show')->whereNumber('refund');
        Route::post('/', [O\RefundController::class, 'store'])->name('store');
    });
    Route::middleware('permission:refunds.approve')->prefix('refund')->name('refunds.')->group(function () {
        Route::post('{refund}/putuskan', [O\RefundController::class, 'decide'])->name('decide');
        Route::post('{refund}/selesaikan', [O\RefundController::class, 'complete'])->name('complete');
    });

    // Pelanggan
    Route::middleware('permission:customers.manage')->prefix('pelanggan')->name('customers.')->group(function () {
        Route::get('/', [O\CustomerController::class, 'index'])->name('index');
        Route::get('baru', [O\CustomerController::class, 'create'])->name('create');
        Route::post('/', [O\CustomerController::class, 'store'])->name('store');
        Route::get('{customer}', [O\CustomerController::class, 'show'])->name('show');
        Route::get('{customer}/ubah', [O\CustomerController::class, 'edit'])->name('edit');
        Route::put('{customer}', [O\CustomerController::class, 'update'])->name('update');
        Route::delete('{customer}', [O\CustomerController::class, 'destroy'])->name('destroy');
    });

    // Pembayaran
    Route::get('pembayaran', [O\PaymentController::class, 'index'])->name('payments.index')->middleware('permission:payments.view');

    // Shift kasir
    Route::middleware('permission:shifts.manage')->prefix('shift')->name('shifts.')->group(function () {
        Route::get('/', [O\ShiftController::class, 'index'])->name('index');
        Route::post('buka', [O\ShiftController::class, 'open'])->name('open');
        Route::post('{shift}/kas', [O\ShiftController::class, 'movement'])->name('movement');
        Route::post('{shift}/tutup', [O\ShiftController::class, 'close'])->name('close');
        Route::get('{shift}', [O\ShiftController::class, 'show'])->name('show');
    });

    // Laporan
    Route::get('laporan', [O\ReportController::class, 'index'])->name('reports.index')->middleware('permission:reports.view');
});
