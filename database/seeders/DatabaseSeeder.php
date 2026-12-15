<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\OperatingHour;
use App\Models\Setting;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permissions::all() as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }
        $super = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
        $super->syncPermissions(Permissions::all());
        if ($admin->permissions()->count() === 0) {          // jangan menimpa konfigurasi yang sudah diubah Super Admin
            $admin->syncPermissions(Permissions::ADMIN_DEFAULT);
        }

        for ($d = 0; $d <= 6; $d++) {
            OperatingHour::firstOrCreate(['day_of_week' => $d], ['open_time' => '08:00:00', 'close_time' => '22:00:00', 'is_closed' => false]);
        }

        $defaults = [
            'business_name' => 'Laundry Josjis',
            'tagline' => 'Cucian beres. Hidup lebih santai.',
            'booking_tolerance_minutes' => '60',
            'deadline_buffer_minutes' => '30',
            'near_deadline_minutes' => '120',
            'slot_interval_minutes' => '30',
            'booking_max_days_ahead' => '14',
            'auto_confirm_bookings' => '0',
            'auto_no_show' => '1',
            'shift_1_start' => '08:00', 'shift_1_end' => '15:00',
            'shift_2_start' => '15:00', 'shift_2_end' => '22:00',
            'contact_phone' => '', 'contact_whatsapp' => '', 'contact_email' => '', 'contact_address' => '',
            'mail_from_name' => 'Laundry Josjis',
            'faqs' => json_encode([
                ['q' => 'Apakah saya harus booking dulu?', 'a' => 'Tidak wajib. Anda bisa langsung datang ke outlet atau booking lewat website tanpa login untuk menghemat waktu.'],
                ['q' => 'Apakah ada layanan antar jemput?', 'a' => 'Belum. Cucian diantar dan diambil langsung di outlet kami.'],
                ['q' => 'Berapa minimum cucian kiloan?', 'a' => 'Minimum pembayaran 5 kg per layanan. Di atas 5 kg ditagih sesuai berat aktual tanpa pembulatan.'],
                ['q' => 'Kapan saya membayar?', 'a' => 'Booking gratis dan tanpa pembayaran. Setelah cucian ditimbang dan invoice final disetujui, Anda dapat membayar tunai, transfer, online, atau saat pengambilan.'],
                ['q' => 'Bagaimana paket Kilat 6 Jam dan Super Kilat 3 Jam?', 'a' => 'Paket ini harus selesai di hari yang sama, sehingga ada batas jam kedatangan. Pilihan akan otomatis nonaktif bila jadwal Anda melewati batas.'],
                ['q' => 'Bagaimana jika nota hilang?', 'a' => 'Hubungi kasir. Kami akan memverifikasi identitas Anda sebelum menyerahkan cucian.'],
            ], JSON_UNESCAPED_UNICODE),
        ];
        foreach ($defaults as $k => $v) {
            if (! Setting::where('key', $k)->exists()) {
                Setting::put($k, $v, str_starts_with($k, 'contact') ? 'website' : 'general');
            }
        }

        Customer::generic();
        $this->call(CatalogSeeder::class);
        $this->seedSuperAdmin($super);
    }

    private function seedSuperAdmin(Role $super): void
    {
        $email = env('SEED_SUPERADMIN_EMAIL', 'superadmin@laundryjosjis.test');
        if (User::where('email', $email)->exists() || User::role('super_admin')->exists()) {
            return;
        }
        $password = env('SEED_SUPERADMIN_PASSWORD') ?: Str::password(14, symbols: false);
        $u = User::create(['name' => 'Super Admin', 'email' => $email, 'password' => $password, 'is_active' => true, 'email_verified_at' => now()]);
        $u->assignRole($super);
        if (! env('SEED_SUPERADMIN_PASSWORD')) {
            $this->command?->warn("Super Admin dibuat: {$email} / {$password} (catat sekarang, tidak ditampilkan lagi)");
        }
    }
}
