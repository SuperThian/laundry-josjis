# Laundry Josjis — Management System

Website booking pelanggan + back office operasional (kasir/POS, produksi, pembayaran, tracking, refund, shift, laporan).
Laravel 13 · MySQL · Blade · Alpine.js · Tailwind v4 · Vite · Spatie Permission · Chart.js · Lucide · Midtrans Snap (Sandbox) · Cloudflare Turnstile.

## Menjalankan (lokal)

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate     # lalu isi DB_* dan kredensial di .env
php artisan migrate --seed                            # master layanan, role/permission, jam operasional, Super Admin
php artisan storage:link
npm run build                                         # atau: npm run dev
php artisan serve                                     # http://localhost:8000
php artisan queue:work                                # email dikirim lewat queue (QUEUE_CONNECTION=database)
php artisan schedule:work                             # No Show otomatis & pengingat kedatangan
```

Super Admin awal: `SEED_SUPERADMIN_EMAIL` / `SEED_SUPERADMIN_PASSWORD` di `.env`
(bila password kosong, password acak ditampilkan sekali saat seeding).

## Konfigurasi eksternal (.env)

| Kebutuhan | Variabel |
|---|---|
| Midtrans **Sandbox** | `MIDTRANS_SERVER_KEY` (`SB-…`), `MIDTRANS_CLIENT_KEY`; URL notifikasi: `POST {APP_URL}/midtrans/notification` (set di dashboard Midtrans Sandbox) |
| Cloudflare Turnstile | `TURNSTILE_ENABLED`, `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` (bawaan: kunci uji resmi Cloudflare) |
| SMTP Gmail | `MAIL_MAILER=smtp`, `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_USERNAME`, `MAIL_PASSWORD` (App Password), `MAIL_FROM_ADDRESS` |

Tanpa kredensial, aplikasi tetap berjalan: pembayaran online menampilkan "belum tersedia", email ditulis ke log, dan tidak ada keberhasilan yang dipalsukan.

## Pengujian

```bash
php artisan test            # memakai database laundry_josjis_test (lihat phpunit.xml)
```

## Catatan arsitektur

- Logika bisnis ada di `app/Services` (`PricingService`, `ScheduleService`, `OrderService`, `PaymentService`, `RefundService`, `ShiftService`); controller hanya memanggilnya.
- Harga selalu dihitung ulang di server dan disimpan sebagai snapshot pada `order_items` (perubahan master tidak mengubah transaksi lama).
- Status pembayaran (`orders.payment_status`) terpisah dari status pengerjaan (`orders.status`); pelunasan hanya ditetapkan oleh pencatatan manual Admin atau webhook Midtrans yang tervalidasi signature & nominal.
- Pembayaran Midtrans Sandbox ditandai `is_sandbox` dan tidak dihitung sebagai pendapatan/uang kas.
