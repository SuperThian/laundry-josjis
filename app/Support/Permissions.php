<?php

namespace App\Support;

/** Daftar permission aplikasi. Role: super_admin (akses penuh), admin (dapat dikonfigurasi), customer. */
class Permissions
{
    public const GROUPS = [
        'Operasional' => [
            'bookings.manage' => 'Kelola booking (konfirmasi, terima, jadwal, No Show)',
            'orders.view' => 'Melihat pesanan',
            'orders.manage' => 'Kelola pesanan (timbang, invoice, ubah paket, batalkan)',
            'pos.use' => 'Menggunakan Kasir/POS',
            'production.manage' => 'Kelola produksi laundry',
            'pickup.manage' => 'Serah terima / pengambilan cucian',
            'complaints.manage' => 'Menangani komplain',
            'refunds.request' => 'Mengajukan refund',
            'refunds.approve' => 'Menyetujui & menyelesaikan refund',
        ],
        'Master Data' => [
            'services.manage' => 'Kelola kategori, layanan, paket & durasi',
            'pricing.manage' => 'Kelola harga & add-on',
            'customers.manage' => 'Kelola pelanggan',
        ],
        'Keuangan' => [
            'payments.view' => 'Melihat pembayaran',
            'payments.record' => 'Mencatat pembayaran manual',
            'shifts.manage' => 'Mengelola shift kasir',
            'reports.view' => 'Melihat laporan',
        ],
        'Pengaturan' => [
            'users.manage' => 'Manajemen pengguna',
            'roles.manage' => 'Role & permission',
            'hours.manage' => 'Jam operasional & aturan booking',
            'email.settings' => 'Pengaturan email',
            'website.settings' => 'Pengaturan website',
            'audit.view' => 'Melihat audit log',
        ],
    ];

    /** Hanya Super Admin; tidak pernah dapat diberikan ke Admin (mencegah privilege escalation). */
    public const SUPER_ONLY = ['users.manage', 'roles.manage', 'refunds.approve', 'audit.view'];

    public const ADMIN_DEFAULT = [
        'bookings.manage', 'orders.view', 'orders.manage', 'pos.use', 'production.manage', 'pickup.manage',
        'complaints.manage', 'refunds.request', 'customers.manage', 'payments.view', 'payments.record', 'shifts.manage',
    ];

    public static function all(): array
    {
        return array_keys(array_merge(...array_values(self::GROUPS)));
    }

    public static function grantableToAdmin(): array
    {
        return array_values(array_diff(self::all(), self::SUPER_ONLY));
    }
}
