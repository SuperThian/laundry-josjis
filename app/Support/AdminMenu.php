<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/** Struktur sidebar admin. Item tampil bila rute tersedia dan pengguna memiliki permission. */
class AdminMenu
{
    public const SECTIONS = [
        'UTAMA' => [
            ['Dashboard', 'layout-dashboard', 'admin.dashboard', null],
            ['Booking', 'calendar-check', 'admin.bookings.index', 'bookings.manage'],
            ['Pemesanan', 'receipt-text', 'admin.orders.index', 'orders.view'],
            ['Kasir/POS', 'calculator', 'admin.pos', 'pos.use'],
        ],
        'OPERASIONAL' => [
            ['Produksi Laundry', 'washing-machine', 'admin.production.index', 'production.manage'],
            ['Siap Diambil', 'package-check', 'admin.pickup.index', 'pickup.manage'],
            ['Komplain', 'message-square-warning', 'admin.complaints.index', 'complaints.manage'],
            ['Pembatalan & Refund', 'undo-2', 'admin.refunds.index', 'refunds.request'],
        ],
        'MASTER DATA' => [
            ['Kategori Layanan', 'layers', 'admin.categories.index', 'services.manage'],
            ['Layanan Laundry', 'shirt', 'admin.services.index', 'services.manage'],
            ['Paket & Durasi', 'timer', 'admin.variants.index', 'services.manage'],
            ['Harga & Add-on', 'tags', 'admin.pricing.index', 'pricing.manage'],
            ['Pelanggan', 'users', 'admin.customers.index', 'customers.manage'],
        ],
        'KEUANGAN' => [
            ['Pembayaran', 'wallet', 'admin.payments.index', 'payments.view'],
            ['Shift Kasir', 'clock', 'admin.shifts.index', 'shifts.manage'],
            ['Laporan', 'chart-column', 'admin.reports.index', 'reports.view'],
        ],
        'PENGATURAN' => [
            ['Manajemen Pengguna', 'user-cog', 'admin.users.index', 'users.manage'],
            ['Role & Permission', 'shield-check', 'admin.roles.index', 'roles.manage'],
            ['Jam Operasional', 'alarm-clock', 'admin.hours.index', 'hours.manage'],
            ['Pengaturan Email', 'mail', 'admin.email.index', 'email.settings'],
            ['Pengaturan Website', 'globe', 'admin.website.index', 'website.settings'],
            ['Audit Log', 'history', 'admin.audit.index', 'audit.view'],
        ],
    ];

    public static function for($user): array
    {
        $out = [];
        foreach (self::SECTIONS as $section => $items) {
            $rows = [];
            foreach ($items as [$label, $icon, $route, $perm]) {
                if (! Route::has($route) || ($perm && ! $user->can($perm))) {
                    continue;
                }
                $base = preg_replace('/\.index$/', '', $route);
                $rows[] = ['label' => $label, 'icon' => $icon, 'url' => route($route), 'active' => request()->routeIs($route, $base.'.*')];
            }
            if ($rows) {
                $out[$section] = $rows;
            }
        }

        return $out;
    }
}
