<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use App\Models\ServiceVariant;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminCoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $role): User
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->assignRole($role);
        if ($role === 'customer') {
            $u->customer()->create(['name' => $u->name, 'email' => $u->email]);
        }

        return $u;
    }

    public function test_authorization_for_three_roles(): void
    {
        $super = $this->user('super_admin');
        $admin = $this->user('admin');
        $customer = $this->user('customer');

        $this->actingAs($customer)->get('/admin')->assertForbidden();
        $this->actingAs($customer)->get('/admin/harga')->assertForbidden();

        $this->actingAs($admin)->get('/admin')->assertOk();
        // Admin default tidak punya akses master/pengaturan/pengguna/role/audit.
        foreach (['/admin/layanan', '/admin/harga', '/admin/pengguna', '/admin/role', '/admin/jam-operasional', '/admin/pengaturan-email', '/admin/pengaturan-website', '/admin/audit-log', '/admin/kategori'] as $url) {
            $this->actingAs($admin)->get($url)->assertForbidden();
        }

        // Nonaktif tidak boleh masuk.
        $admin->update(['is_active' => false]);
        $this->actingAs($admin)->get('/admin')->assertRedirect();   // sesi dihentikan, diarahkan ke login
        $this->assertGuest();

        foreach (['/admin', '/admin/kategori', '/admin/kategori/create', '/admin/layanan', '/admin/layanan/create', '/admin/paket', '/admin/harga',
            '/admin/pengguna', '/admin/pengguna/baru', '/admin/role', '/admin/jam-operasional', '/admin/pengaturan-email', '/admin/pengaturan-website', '/admin/audit-log'] as $url) {
            $this->actingAs($super)->get($url)->assertOk();
        }
        $svc = Service::first();
        $this->actingAs($super)->get("/admin/layanan/{$svc->id}/edit")->assertOk();
        $this->actingAs($super)->get('/admin/pengguna/'.$admin->id)->assertOk();
    }

    public function test_super_admin_can_grant_admin_permission_but_never_super_only_ones(): void
    {
        $super = $this->user('super_admin');
        $admin = $this->user('admin');

        $this->actingAs($super)->put('/admin/role', ['permissions' => ['pricing.manage', 'reports.view', 'users.manage', 'roles.manage', 'refunds.approve', 'audit.view']])->assertRedirect();
        $names = Role::findByName('admin')->fresh()->permissions->pluck('name')->all();
        $this->assertContains('pricing.manage', $names);
        $this->assertContains('reports.view', $names);
        $this->assertNotContains('users.manage', $names);
        $this->assertNotContains('roles.manage', $names);
        $this->assertNotContains('refunds.approve', $names);
        $this->assertNotContains('audit.view', $names);

        $this->actingAs($admin->fresh())->get('/admin/harga')->assertOk();
        $this->actingAs($admin->fresh())->get('/admin/pengguna')->assertForbidden();
        $this->actingAs($admin->fresh())->put('/admin/role', ['permissions' => ['users.manage']])->assertForbidden();
    }

    public function test_super_admin_cannot_lose_own_access_or_last_super_admin(): void
    {
        $super = User::role('super_admin')->first();
        $this->actingAs($super)->put('/admin/pengguna/'.$super->id, ['name' => $super->name, 'email' => $super->email, 'role' => 'admin', 'is_active' => 1])->assertSessionHasErrors('role');
        $this->actingAs($super)->put('/admin/pengguna/'.$super->id, ['name' => $super->name, 'email' => $super->email, 'role' => 'super_admin'])->assertSessionHasErrors('role');
        $this->assertTrue($super->fresh()->hasRole('super_admin'));
        $this->assertTrue($super->fresh()->is_active);

        $other = $this->user('super_admin');
        $this->actingAs($super)->put('/admin/pengguna/'.$other->id, ['name' => $other->name, 'email' => $other->email, 'role' => 'admin', 'is_active' => 1])->assertRedirect();
        $this->assertTrue($other->fresh()->hasRole('admin'));

        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/admin/pengguna', ['name' => 'X', 'email' => 'x@e.test', 'role' => 'super_admin', 'password' => 'Abcdef12'])->assertForbidden();
    }

    public function test_master_price_change_does_not_alter_old_orders_and_closed_package_blocks_new_booking(): void
    {
        $super = $this->user('super_admin');
        $variant = ServiceVariant::whereHas('service', fn ($q) => $q->where('slug', 'cuci-kering'))->whereHas('speed', fn ($q) => $q->where('code', 'regular'))->first();
        \Carbon\Carbon::setTestNow('2026-12-16 10:00:00');
        $order = app(OrderService::class)->create([
            'name' => 'T', 'phone' => '1', 'arrival_at' => \Carbon\Carbon::parse('2026-12-16 13:00'), 'items' => [['variant_id' => $variant->id, 'qty' => 5]],
        ], 'website');
        $this->assertSame(25000, $order->estimated_total);

        $this->actingAs($super)->put('/admin/harga', ['prices' => [$variant->id => 9999]])->assertRedirect();
        $this->assertSame(9999, $variant->fresh()->price);
        $this->assertSame(5000, (int) $order->items()->first()->unit_price);

        $this->actingAs($super)->put('/admin/paket/varian/'.$variant->id, ['price' => 5000, 'is_active' => 1, 'is_closed' => 1, 'closed_note' => 'penuh'])->assertRedirect();
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(OrderService::class)->create(['name' => 'T2', 'phone' => '2', 'arrival_at' => \Carbon\Carbon::parse('2026-12-16 14:00'), 'items' => [['variant_id' => $variant->id, 'qty' => 5]]], 'website');
    }

    public function test_service_crud_settings_and_audit(): void
    {
        $super = $this->user('super_admin');
        $cat = \App\Models\ServiceCategory::first();

        $this->actingAs($super)->post('/admin/layanan', [
            'service_category_id' => $cat->id, 'name' => 'Cuci Bantal', 'price_unit' => 'pcs', 'sort_order' => 99, 'is_active' => 1,
            'steps' => [['code' => 'wash', 'name' => 'Cuci'], ['code' => 'qc', 'name' => 'Quality Control'], ['code' => 'packing', 'name' => 'Packing']],
        ])->assertRedirect();
        $svc = Service::where('name', 'Cuci Bantal')->firstOrFail();
        $this->assertSame(['wash', 'qc', 'packing'], $svc->steps->pluck('code')->all());
        $this->assertNull($svc->min_qty);

        $this->actingAs($super)->post('/admin/paket/varian', ['service_id' => $svc->id, 'speed_option_id' => \App\Models\SpeedOption::where('code', 'regular')->value('id'), 'price' => 20000])->assertRedirect();
        $this->assertSame(1, $svc->variants()->count());

        $this->actingAs($super)->put('/admin/jam-operasional', [
            'hours' => collect(range(0, 6))->mapWithKeys(fn ($d) => [$d => ['open_time' => '09:00', 'close_time' => '21:00']])->all(),
            'booking_tolerance_minutes' => 45, 'deadline_buffer_minutes' => 20, 'near_deadline_minutes' => 90, 'slot_interval_minutes' => 30, 'booking_max_days_ahead' => 10,
            'shift_1_start' => '09:00', 'shift_1_end' => '15:00', 'shift_2_start' => '15:00', 'shift_2_end' => '21:00',
        ])->assertRedirect();
        $this->assertSame(45, \App\Models\Setting::int('booking_tolerance_minutes'));
        $this->assertSame('21:00:00', \App\Models\OperatingHour::where('day_of_week', 3)->value('close_time'));
        $this->assertSame(20, app(\App\Services\ScheduleService::class)->bufferMinutes());

        $this->actingAs($super)->put('/admin/pengaturan-website', ['business_name' => 'Laundry Josjis', 'tagline' => 'Tagline baru', 'faqs' => [['q' => 'A?', 'a' => 'B'], ['q' => '', 'a' => '']]])->assertRedirect();
        $this->assertSame([['q' => 'A?', 'a' => 'B']], \App\Models\Setting::json('faqs'));

        $this->actingAs($super)->put('/admin/pengaturan-email', ['mail_from_name' => 'Josjis', 'mail_booking_created' => 1])->assertRedirect();
        $this->assertFalse(\App\Models\Setting::bool('mail_cancelled', true));
        $this->actingAs($super)->post('/admin/pengaturan-email/tes', ['to' => 'a@b.test'])->assertRedirect();

        $this->actingAs($super)->get('/admin/audit-log?q=Cuci')->assertOk()->assertSee('service.created');
        $this->actingAs($super)->get('/admin')->assertOk()->assertSee('Dashboard');
    }
}
