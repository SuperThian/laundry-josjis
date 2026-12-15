<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\ServiceVariant;
use App\Models\User;
use App\Services\OrderService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        Carbon::setTestNow('2026-12-16 10:00:00');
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

    private function booking(?User $owner = null, string $speed = 'regular'): Order
    {
        $v = ServiceVariant::whereHas('service', fn ($q) => $q->where('slug', 'cuci-kering'))->whereHas('speed', fn ($q) => $q->where('code', $speed))->first();

        return app(OrderService::class)->create([
            'name' => 'Tamu', 'phone' => '0811', 'arrival_at' => Carbon::parse('2026-12-16 13:00'), 'items' => [['variant_id' => $v->id, 'qty' => 5]],
        ], 'website', null, $owner);
    }

    public function test_customer_cannot_reach_other_customers_orders_or_back_office(): void
    {
        $a = $this->user('customer');
        $b = $this->user('customer');
        $orderB = $this->booking($b);
        $orderA = $this->booking($a);

        $this->actingAs($a)->get('/akun/pesanan/'.$orderB->tracking_token)->assertNotFound();
        $this->actingAs($a)->get('/akun/pesanan/'.$orderA->tracking_token)->assertOk();
        $this->actingAs($a)->post('/akun/pesanan/'.$orderB->tracking_token.'/batal', ['reason' => 'x'])->assertStatus(403);
        $this->assertSame('pending_confirmation', $orderB->fresh()->status);

        foreach (['/admin', '/admin/pemesanan', '/admin/pemesanan/'.$orderB->id, '/admin/pembayaran', '/admin/laporan', '/admin/kasir'] as $u) {
            $this->actingAs($a)->get($u)->assertForbidden();
        }
        $this->actingAs($a)->post('/admin/pemesanan/'.$orderB->id.'/batal', ['reason' => 'x'])->assertForbidden();
        $this->get('/t/'.str_repeat('a', 40))->assertNotFound();
    }

    public function test_admin_cannot_decide_refunds_or_escalate(): void
    {
        $admin = $this->user('admin');
        $refund = \App\Models\Refund::create(['order_id' => $this->booking()->id, 'amount' => 1000, 'reason' => 'uji', 'status' => 'requested']);
        $this->actingAs($admin)->post('/admin/refund/'.$refund->id.'/putuskan', ['decision' => 'approve'])->assertStatus(403);
        $this->assertSame('requested', $refund->fresh()->status);
        $this->actingAs($admin)->put('/admin/role', ['permissions' => ['users.manage']])->assertForbidden();
        $this->actingAs($admin)->post('/admin/pengguna', ['name' => 'X', 'email' => 'x@e.test', 'role' => 'super_admin', 'password' => 'Abcdef12'])->assertForbidden();
        $this->assertFalse($admin->can('refunds.approve'));
    }

    public function test_no_show_customer_arriving_late_reuses_same_order(): void
    {
        $os = app(OrderService::class);
        $admin = $this->user('admin');
        $order = $this->booking();
        $count = Order::count();
        $os->markNoShow($order);
        $this->assertSame('no_show', $order->fresh()->status);

        // POS lookup menemukan order yang sama (tidak membuat transaksi baru)
        $this->actingAs($admin)->getJson('/admin/kasir/cari?q='.$order->order_no)->assertJson(['found' => true]);
        Carbon::setTestNow('2026-12-16 14:30');
        $os->receive($order, $admin);
        $this->assertSame('received', $order->fresh()->status);
        $this->assertNull($order->fresh()->no_show_at);
        $this->assertSame($count, Order::count());
    }

    public function test_sandbox_payments_never_count_as_real_revenue(): void
    {
        $super = $this->user('super_admin');
        $order = $this->booking();
        Payment::create(['order_id' => $order->id, 'method' => 'midtrans', 'status' => 'paid', 'amount' => 70000, 'is_sandbox' => true, 'paid_at' => now()]);
        Payment::create(['order_id' => $order->id, 'method' => 'cash', 'status' => 'paid', 'amount' => 25000, 'is_sandbox' => false, 'paid_at' => now()]);

        $r = $this->actingAs($super)->get('/admin');
        $r->assertOk()->assertViewHas('finance', fn ($f) => $f['today'] === 25000 && $f['sandbox'] === 70000);
        $this->actingAs($super)->get('/admin/laporan')->assertOk()->assertSee('Rp25.000')->assertSee('Rp70.000');
    }

    public function test_midtrans_webhook_over_http_rejects_bad_signature(): void
    {
        $this->postJson('/midtrans/notification', ['order_id' => 'X', 'status_code' => '200', 'gross_amount' => '1.00', 'transaction_status' => 'settlement', 'signature_key' => 'palsu'])->assertStatus(403);
    }

    public function test_pos_ignores_browser_supplied_prices(): void
    {
        $admin = $this->user('admin');
        $v = ServiceVariant::whereHas('service', fn ($q) => $q->where('slug', 'cuci-kering'))->whereHas('speed', fn ($q) => $q->where('code', 'regular'))->first();
        app(\App\Services\ShiftService::class)->open($admin, 0);
        $this->actingAs($admin)->post('/admin/kasir', [
            'source' => 'walk_in', 'payment_term' => 'on_pickup', 'idempotency_key' => 'k-pos-1',
            'items' => [['variant_id' => $v->id, 'qty' => '3', 'price' => 1, 'unit_price' => 1, 'total' => 1]],
            'cart_json' => json_encode([['variantId' => $v->id, 'price' => 1, 'qty' => 3]]),
        ]);
        $o = Order::latest('id')->first();
        $this->assertNotNull($o);
        $this->assertSame(25000, $o->total);   // 5 kg minimum x 5000, bukan harga kiriman browser
    }
}
