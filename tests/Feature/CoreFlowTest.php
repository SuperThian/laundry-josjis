<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use App\Models\ServiceVariant;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\PricingService;
use App\Services\RefundService;
use App\Services\ScheduleService;
use App\Services\ShiftService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CoreFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Carbon::setTestNow('2026-12-16 10:00:00'); // Rabu
    }

    private function variant(string $service, string $speed = 'regular'): ServiceVariant
    {
        return ServiceVariant::whereHas('service', fn ($q) => $q->where('slug', $service))
            ->whereHas('speed', fn ($q) => $q->where('code', $speed))->firstOrFail();
    }

    private function admin(): User
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->assignRole('admin');

        return $u;
    }

    private function line(string $svc, string $qty, string $speed = 'regular', array $addons = []): array
    {
        return ['variant_id' => $this->variant($svc, $speed)->id, 'qty' => $qty, 'addons' => $addons];
    }

    public function test_minimum_5kg_and_actual_weight_without_rounding(): void
    {
        $p = app(PricingService::class);
        $this->assertSame('5.00', $p->billedQty('3.5', '5'));
        $this->assertSame('5.70', $p->billedQty('5.7', '5'));
        $this->assertSame('8.00', $p->billedQty('8', '5'));
        $q = $p->quote([$this->line('cuci-kering-setrika', '3.5')]);
        $this->assertSame(40000, $q[0]['priced']['line_total']);   // 5 kg x 8000
        $q = $p->quote([$this->line('cuci-kering-setrika', '5.7')]);
        $this->assertSame(45600, $q[0]['priced']['line_total']);   // 5,7 kg x 8000
    }

    public function test_identical_lines_merge_so_minimum_is_not_repeated(): void
    {
        $q = app(PricingService::class)->quote([$this->line('cuci-kering', '3'), $this->line('cuci-kering', '3')]);
        $this->assertCount(1, $q);
        $this->assertSame('6.00', $q[0]['estimated_qty']);
        $this->assertSame(30000, $q[0]['priced']['line_total']);
    }

    public function test_per_order_addon_charged_once_and_unit_addons_scale(): void
    {
        $prem = \App\Models\Addon::where('code', 'pewangi-premium')->value('id');
        $steam = \App\Models\Addon::where('code', 'setrika-uap')->value('id');
        $q = app(PricingService::class)->quote([
            $this->line('cuci-kering-setrika', '6', 'regular', [$prem => 1, $steam => 1]),
            $this->line('setrika-saja', '5', 'regular', [$prem => 1]),
        ]);
        $this->assertSame(5000 + 18000, $q[0]['priced']['addons_total']);   // premium 5000 + uap 3000 x 6kg
        $this->assertSame(0, $q[1]['priced']['addons_total']);              // pewangi per order tidak dikenakan dua kali
    }

    public function test_pcs_service_has_no_minimum_and_incompatible_addon_rejected(): void
    {
        $q = app(PricingService::class)->quote([$this->line('jas', '2')]);
        $this->assertSame(90000, $q[0]['priced']['line_total']);
        $steam = \App\Models\Addon::where('code', 'setrika-uap')->value('id');
        $this->expectException(ValidationException::class);
        app(PricingService::class)->quote([$this->line('jas', '1', 'regular', [$steam => 1])]);
    }

    public function test_same_day_cutoff_with_buffer(): void
    {
        $s = app(ScheduleService::class);
        $kilat = $this->variant('cuci-kering', 'kilat');
        $sk = $this->variant('cuci-kering', 'super_kilat');
        $d = Carbon::parse('2026-12-17');
        $this->assertTrue($s->check($kilat, $d->copy()->setTime(15, 30))['available']);
        $this->assertFalse($s->check($kilat, $d->copy()->setTime(15, 31))['available']);
        $this->assertTrue($s->check($sk, $d->copy()->setTime(18, 30))['available']);
        $this->assertFalse($s->check($sk, $d->copy()->setTime(18, 45))['available']);
        $this->assertFalse($s->check($variantRegular = $this->variant('cuci-kering'), $d->copy()->setTime(22, 0))['available']);
        $this->assertTrue($s->check($variantRegular, $d->copy()->setTime(21, 30))['available']);
        // Berdasarkan jadwal kedatangan, bukan waktu membuka website.
        $this->assertFalse($s->check($kilat, $d->copy()->setTime(7, 0))['available']);
    }

    public function test_guest_booking_to_pickup_full_flow_without_duplicate_order(): void
    {
        $os = app(OrderService::class);
        $admin = $this->admin();

        $order = $os->create([
            'name' => 'Budi', 'phone' => '0812345', 'email' => 'budi@example.test', 'idempotency_key' => 'k1',
            'arrival_at' => Carbon::parse('2026-12-16 13:00'),
            'items' => [$this->line('cuci-kering-setrika', '3')],
        ], 'website');
        $this->assertSame('pending_confirmation', $order->status);
        $this->assertSame(40000, $order->estimated_total);
        $this->assertSame($order->id, $os->create(['idempotency_key' => 'k1', 'items' => [$this->line('cuci-kering', '3')]], 'website')->id);

        $os->confirm($order, $admin);
        $os->receive($order, $admin);
        $item = $order->items()->first();
        $order = $os->recordWeights($order, [$item->id => '6.4'], $admin);
        $this->assertSame('weighing', $order->status);
        $this->assertSame(51200, $order->total);
        $this->assertSame('6.40', $item->fresh()->billed_qty);

        $order = $os->approveInvoice($order, 'customer_online');
        $this->assertSame('invoice_approved', $order->status);
        $this->assertTrue($item->fresh()->deadline_at->equalTo(Carbon::parse('2026-12-19 10:00')));

        // Tidak boleh menyerahkan/menyelesaikan sebelum siap & lunas.
        $order = $os->startProduction($order, $admin);
        foreach (range(1, 6) as $i) {
            $order = $os->completeStep($item->fresh(), $admin);
        }
        $this->assertSame('ready_for_pickup', $order->status);

        try {
            $os->handOver($order, ['pickup_code' => $order->pickup_code], $admin);
            $this->fail('Harus ditolak karena belum lunas');
        } catch (ValidationException) {
        }

        $shift = app(ShiftService::class)->open($admin, 100000);
        $pay = app(PaymentService::class);
        $pay->recordManual($order, 'cash', 51200, $admin, null, 60000);
        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(151200, $shift->fresh()->computeExpectedCash());

        try {
            $os->handOver($order, ['pickup_code' => 'SALAH1'], $admin);
            $this->fail('Kode salah harus ditolak');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('pickup_code', $e->errors());
        }
        $done = $os->handOver($order, ['pickup_code' => strtolower($order->pickup_code), 'receiver_name' => 'Ani'], $admin);
        $this->assertSame('completed', $done->status);
        $this->assertSame(1, Order::count());
    }

    public function test_same_day_package_blocked_when_customer_arrives_too_late(): void
    {
        $os = app(OrderService::class);
        $order = $os->create([
            'name' => 'Sari', 'phone' => '081', 'arrival_at' => Carbon::parse('2026-12-16 15:00'),
            'items' => [$this->line('cuci-kering', '5', 'kilat')],
        ], 'website');
        Carbon::setTestNow('2026-12-16 16:30');
        $this->expectException(ValidationException::class);
        $os->receive($order, $this->admin());
    }

    public function test_server_rejects_unavailable_package_on_booking(): void
    {
        $this->expectException(ValidationException::class);
        app(OrderService::class)->create([
            'name' => 'X', 'phone' => '1', 'arrival_at' => Carbon::parse('2026-12-16 17:00'),
            'items' => [$this->line('cuci-kering', '5', 'kilat')],
        ], 'website');
    }

    private function paidOrder(int $amount = 40000): array
    {
        $os = app(OrderService::class);
        $admin = $this->admin();
        $order = $os->create([
            'name' => 'Walk', 'phone' => '0899', 'items' => [$this->line('cuci-kering-setrika', '5')], 'actuals' => [$this->variant('cuci-kering-setrika')->id => '5'],
        ], 'walk_in', $admin);
        $this->assertSame('invoice_approved', $order->status);
        app(ShiftService::class)->open($admin, 0);
        app(PaymentService::class)->recordManual($order, 'cash', $order->total, $admin);

        return [$order->fresh(), $admin];
    }

    public function test_walk_in_pos_creates_approved_invoice_and_payment(): void
    {
        [$order] = $this->paidOrder();
        $this->assertSame(40000, $order->total);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('walk_in', $order->source);
    }

    public function test_cancel_rules(): void
    {
        $os = app(OrderService::class);
        $order = $os->create(['name' => 'A', 'phone' => '1', 'arrival_at' => Carbon::parse('2026-12-16 12:00'), 'items' => [$this->line('cuci-kering', '5')]], 'website');
        $this->assertFalse($os->cancel($order, 'berubah rencana', 'customer'));
        $this->assertSame('cancelled', $order->fresh()->status);

        [$paid, $admin] = $this->paidOrder();
        $os->startProduction($paid, $admin);
        $this->expectException(ValidationException::class);
        $os->cancel($paid->fresh(), 'x', 'admin', $admin);
    }

    public function test_refund_limits_workflow_and_no_double_processing(): void
    {
        [$order, $admin] = $this->paidOrder();
        $super = User::factory()->create(['is_active' => true]);
        $super->assignRole('super_admin');
        $rs = app(RefundService::class);

        try {
            $rs->request($order, 40001, 'terlalu besar', $admin);
            $this->fail('nominal melebihi harus ditolak');
        } catch (ValidationException) {
        }
        $r1 = $rs->request($order, 15000, 'sebagian', $admin);
        // pengajuan kedua tak boleh melewati sisa yang bisa direfund
        try {
            $rs->request($order, 30000, 'berlebih', $admin);
            $this->fail('harus ditolak');
        } catch (ValidationException) {
        }
        $rs->decide($r1, true, 'ok', $super);
        app(ShiftService::class)->open($super, 0);
        $rs->complete($r1->fresh(), 'cash', null, $super);
        $order->refresh();
        $this->assertSame('partially_refunded', $order->payment_status);
        $this->assertSame(15000, $order->refunded_total);

        $this->expectException(ValidationException::class);
        $rs->complete($r1->fresh(), 'cash', null, $super);   // tidak dapat diproses dua kali
    }

    public function test_midtrans_webhook_signature_amount_idempotency_and_duplicate(): void
    {
        $os = app(OrderService::class);
        $admin = $this->admin();
        $order = $os->create([
            'name' => 'M', 'phone' => '0877', 'items' => [$this->line('cuci-kering', '5')], 'actuals' => [$this->variant('cuci-kering')->id => '5'],
        ], 'walk_in', $admin);

        \Illuminate\Support\Facades\Http::fake([
            'app.sandbox.midtrans.com/*' => \Illuminate\Support\Facades\Http::response(['token' => 'snap-token-1', 'redirect_url' => 'x'], 201),
        ]);
        $pay = app(PaymentService::class);
        $p = $pay->createSnap($order);
        $this->assertSame('pending', $p->status);
        $this->assertSame('snap-token-1', $p->snap_token);
        $this->assertSame($p->id, $pay->createSnap($order)->id);   // token dipakai ulang
        $this->assertSame('pending', $order->fresh()->payment_status);

        $key = config('services.midtrans.server_key');
        $payload = fn (string $status, ?string $amount = null) => [
            'order_id' => $p->midtrans_order_id, 'status_code' => '200', 'gross_amount' => $amount ?? '25000.00',
            'transaction_status' => $status, 'fraud_status' => 'accept', 'payment_type' => 'qris',
            'signature_key' => hash('sha512', $p->midtrans_order_id.'200'.($amount ?? '25000.00').$key),
        ];

        $bad = $payload('settlement');
        $bad['signature_key'] = 'palsu';
        $this->assertSame(403, $pay->handleNotification($bad)[0]);
        $this->assertSame(400, $pay->handleNotification($payload('settlement', '1000.00'))[0]);
        $this->assertSame('pending', $order->fresh()->payment_status);        // belum lunas karena callback tak valid

        $this->assertSame(200, $pay->handleNotification($payload('settlement'))[0]);
        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(25000, $order->paid_total);
        $this->assertTrue($p->fresh()->is_sandbox);

        $this->assertSame(200, $pay->handleNotification($payload('settlement'))[0]);   // idempotent
        $this->assertSame(25000, $order->fresh()->paid_total);
    }

    public function test_guest_order_is_not_auto_linked_to_account_and_claim_requires_code(): void
    {
        $os = app(OrderService::class);
        $order = $os->create(['name' => 'Tamu', 'phone' => '0811', 'email' => 'x@example.test', 'arrival_at' => Carbon::parse('2026-12-16 12:00'), 'items' => [$this->line('cuci-kering', '5')]], 'website');
        $user = User::factory()->create(['email' => 'x@example.test', 'phone' => '0811']);
        $user->assignRole('customer');
        $user->customer()->create(['name' => 'Tamu', 'phone' => '0811', 'email' => 'x@example.test']);
        $this->assertNotSame($user->customer->id, $order->fresh()->customer_id);

        try {
            $os->claim($user, $order->order_no, 'SALAH1');
            $this->fail('harus gagal');
        } catch (ValidationException) {
        }
        $os->claim($user, $order->order_no, $order->pickup_code);
        $this->assertSame($user->customer->id, $order->fresh()->customer_id);
    }
}
