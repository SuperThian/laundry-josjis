<?php

use App\Http\Controllers\Admin\Core as C;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'staff'])->group(function () {
    Route::get('/', [C\DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('permission:services.manage')->group(function () {
        Route::resource('kategori', C\CategoryController::class)->parameters(['kategori' => 'category'])->names('categories')->except('show');
        Route::resource('layanan', C\ServiceController::class)->parameters(['layanan' => 'service'])->names('services')->except('show');
        Route::get('paket', [C\VariantController::class, 'index'])->name('variants.index');
        Route::post('paket/kecepatan', [C\VariantController::class, 'storeSpeed'])->name('variants.speeds.store');
        Route::put('paket/kecepatan/{speed}', [C\VariantController::class, 'updateSpeed'])->name('variants.speeds.update');
        Route::post('paket/varian', [C\VariantController::class, 'storeVariant'])->name('variants.store');
        Route::put('paket/varian/{variant}', [C\VariantController::class, 'updateVariant'])->name('variants.update');
        Route::delete('paket/varian/{variant}', [C\VariantController::class, 'destroyVariant'])->name('variants.destroy');
    });

    Route::middleware('permission:pricing.manage')->group(function () {
        Route::get('harga', [C\PricingController::class, 'index'])->name('pricing.index');
        Route::put('harga', [C\PricingController::class, 'updatePrices'])->name('pricing.prices');
        Route::post('harga/addon', [C\PricingController::class, 'storeAddon'])->name('pricing.addons.store');
        Route::put('harga/addon/{addon}', [C\PricingController::class, 'updateAddon'])->name('pricing.addons.update');
        Route::delete('harga/addon/{addon}', [C\PricingController::class, 'destroyAddon'])->name('pricing.addons.destroy');
    });

    Route::middleware('permission:users.manage')->group(function () {
        Route::get('pengguna', [C\UserController::class, 'index'])->name('users.index');
        Route::get('pengguna/baru', [C\UserController::class, 'create'])->name('users.create');
        Route::post('pengguna', [C\UserController::class, 'store'])->name('users.store');
        Route::get('pengguna/{user}', [C\UserController::class, 'edit'])->name('users.edit');
        Route::put('pengguna/{user}', [C\UserController::class, 'update'])->name('users.update');
    });

    Route::middleware('permission:roles.manage')->group(function () {
        Route::get('role', [C\RoleController::class, 'index'])->name('roles.index');
        Route::put('role', [C\RoleController::class, 'update'])->name('roles.update');
    });

    Route::middleware('permission:hours.manage')->group(function () {
        Route::get('jam-operasional', [C\HoursController::class, 'index'])->name('hours.index');
        Route::put('jam-operasional', [C\HoursController::class, 'update'])->name('hours.update');
    });

    Route::middleware('permission:email.settings')->group(function () {
        Route::get('pengaturan-email', [C\EmailSettingsController::class, 'index'])->name('email.index');
        Route::put('pengaturan-email', [C\EmailSettingsController::class, 'update'])->name('email.update');
        Route::post('pengaturan-email/tes', [C\EmailSettingsController::class, 'test'])->name('email.test')->middleware('throttle:5,1');
    });

    Route::middleware('permission:website.settings')->group(function () {
        Route::get('pengaturan-website', [C\WebsiteSettingsController::class, 'index'])->name('website.index');
        Route::put('pengaturan-website', [C\WebsiteSettingsController::class, 'update'])->name('website.update');
    });

    Route::get('audit-log', [C\AuditController::class, 'index'])->name('audit.index')->middleware('permission:audit.view');
});
