<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Refund;
use App\Models\ServiceVariant;
use App\Models\User;
use App\Services\OrderService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOpsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Carbon::setTestNow('2026-12-16 10:00:00'); // Rabu
    }

    private function user(string $role): User
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->assignRole($role);

        return $u;
    }

    private function variant(string $service = 'cuci-kering-setrika', string $speed = 'regular'): ServiceVariant
    {
        return ServiceVariant::whereHas('service', fn ($q) => $q->where('slug', $service))->whereHas('speed', fn ($q) => $q->where('code', $speed))->firstOrFail();
    }

    private function booking(string $arrival = '2026-12-16 13:00'): Order
    {
        return app(OrderService::class)->create([
            'name' => 'Budi', 'phone' => '0812345', 'arrival_at' => Carbon::parse($arrival),
            'items' => [['variant_id' => $this->variant()->id, 'qty' => '3.5']],
        ], 'website');
    }

    private function posPayload(array $over = []): array
    {
        return array_merge([
            'source' => 'walk_in', 'name' => 'Sari', 'phone' => '0899111',
            'items' => [['variant_id' => $this->variant()->id, 'qty' => '6.2']],
            'payment_term' => 'now', 'pay_method' => 'cash', 'tendered' => 60000, 'idempotency_key' => 'pos-'.uniqid(),
        ], $over);
    }

    public function test_access_control_and_all_pages_render(): void
    {
        $admin = $this->user('admin');
        $super = $this->user('super_admin');
        $order = $this->booking();
        Complaint::create(['ticket_no' => 'KP-1', 'type' => 'cancellation_request', 'order_id' => $order->id, 'name' => 'Budi', 'subject' => 'Batal', 'message' => 'Mohon batalkan']);
        $c = Complaint::first();

        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));
        $this->actingAs($this->user('customer'))->get(route('admin.orders.index'))->assertForbidden();

        $this->actingAs($admin);
        foreach (['admin.bookings.index', 'admin.orders.index', 'admin.pos', 'admin.production.index', 'admin.pickup.index', 'admin.complaints.index', 'admin.refunds.index',
            'admin.customers.index', 'admin.customers.create', 'admin.payments.index', 'admin.shifts.index'] as $name) {
            $this->get(route($name))->assertOk();
        }
        $this->get(route('admin.refunds.index', ['tab' => 'refund']))->assertOk();
        $this->get(route('admin.bookings.show', $order))->assertOk()->assertSee('Ubah jadwal');
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee($order->order_no);
        $this->get(route('admin.orders.nota', $order))->assertOk()->assertSee('<svg', false)->assertSee('Cetak');
        $this->get(route('admin.orders.label', $order))->assertOk()->assertSee('<svg', false);
        $this->get(route('admin.complaints.show', $c))->assertOk()->assertSee('Batalkan pesanan');
        $this->get(route('admin.bookings.slots', ['date' => '2026-12-17']))->assertOk()->assertJsonStructure(['slots']);
        $this->get(route('admin.customers.show', $order->customer))->assertOk();
        // Admin tidak memiliki laporan (reports.view) maupun persetujuan refund.
        $this->get(route('admin.reports.index'))->assertForbidden();

        $this->actingAs($super)->get(route('admin.reports.index'))->assertOk()->assertSee('Transaksi Midtrans Sandbox');
        $this->get(route('admin.reports.index', ['export' => 'csv', 'report' => 'sources']))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get(route('admin.reports.index', ['export' => 'csv', 'report' => 'nope']))->assertNotFound();

        // Admin dengan izin dicabut tidak bisa mengakses (backend enforcement).
        \Spatie\Permission\Models\Role::findByName('admin')->revokePermissionTo('payments.view');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($this->user('admin'))->get(route('admin.payments.index'))->assertForbidden();
    }

    public function test_booking_to_pickup_flow_on_same_order(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin);
        $order = $this->booking();
        $this->assertSame('pending_confirmation', $order->status);

        $this->post(route('admin.bookings.confirm', $order))->assertSessionHas('success');
        $this->post(route('admin.bookings.receive', $order))->assertRedirect(route('admin.orders.show', $order));
        $this->assertSame(1, Order::count());
        $this->assertSame('received', $order->fresh()->status);

        // Timbang 3,5 kg -> ditagih minimum 5 kg (Rp40.000), lalu setujui di kasir.
        $item = $order->items()->first();
        $this->post(route('admin.orders.weigh', $order), ['actuals' => [$item->id => '3,5'], 'after' => 'approve'])->assertSessionHas('success');
        $order->refresh();
        $this->assertSame('invoice_approved', $order->status);
        $this->assertSame(40000, $order->total);
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('Mulai produksi');

        $this->post(route('admin.production.start', $order))->assertSessionHas('success');
        $this->get(route('admin.production.index'))->assertOk()->assertSee('Selesaikan tahap: Cuci');
        $item->refresh();
        for ($i = 0; $i < 6; $i++) {
            $this->post(route('admin.production.step', $item))->assertSessionHasNoErrors();
        }
        $this->assertSame('ready_for_pickup', $order->fresh()->status);

        // Belum lunas -> ditolak; kode salah -> ditolak.
        $this->post(route('admin.pickup.handover', $order), ['pickup_code' => $order->pickup_code])->assertSessionHasErrors('payment');
        $this->post(route('admin.orders.pay', $order), ['method' => 'cash', 'amount' => 40000, 'tendered' => 50000])->assertSessionHasErrors('method'); // tanpa shift
        $this->post(route('admin.shifts.open'), ['opening_cash' => 100000, 'shift_no' => 1])->assertSessionHas('success');
        $this->post(route('admin.orders.pay', $order), ['method' => 'cash', 'amount' => 40000, 'tendered' => 50000])->assertSessionHas('success');
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->get(route('admin.pickup.index', ['q' => $order->pickup_code]))->assertOk()->assertSee($order->order_no);
        $this->post(route('admin.pickup.handover', $order), ['pickup_code' => 'SALAH1'])->assertSessionHasErrors('pickup_code');
        $this->post(route('admin.pickup.handover', $order), ['pickup_code' => strtolower($order->pickup_code), 'receiver_name' => 'Ibu Budi'])->assertSessionHas('success');
        $order->refresh();
        $this->assertSame('completed', $order->status);
        $this->assertSame('Ibu Budi', $order->picked_up_by_name);
    }

    public function test_booking_actions_reschedule_variant_no_show_cancel(): void
    {
        $this->actingAs($this->user('admin'));
        $o = $this->booking('2026-12-16 18:00');
        $this->post(route('admin.bookings.reschedule', $o), ['date' => '2026-12-17', 'slot' => '09:00'])->assertSessionHas('success');
        $this->assertSame('2026-12-17 09:00', $o->fresh()->arrival_at->format('Y-m-d H:i'));
        $this->post(route('admin.bookings.reschedule', $o), ['date' => '2026-12-17', 'slot' => '23:00'])->assertSessionHasErrors();

        // Paket pengganti dari layanan yang sama
        $item = $o->items()->first();
        $kilat = $this->variant('cuci-kering-setrika', 'kilat');
        $this->post(route('admin.bookings.variant', [$o, $item]), ['variant_id' => $kilat->id])->assertSessionHas('success');
        $this->assertSame($kilat->id, $item->fresh()->service_variant_id);
        $other = $this->variant('jas');
        $this->post(route('admin.bookings.variant', [$o, $item]), ['variant_id' => $other->id])->assertSessionHasErrors();

        $this->post(route('admin.bookings.no-show', $o))->assertSessionHas('success');
        $this->assertSame('no_show', $o->fresh()->status);
        $this->post(route('admin.bookings.cancel', $o), ['reason' => 'x'])->assertSessionHasErrors('order'); // No Show tidak dapat dibatalkan lagi
        $o2 = $this->booking('2026-12-16 15:00');
        $this->post(route('admin.bookings.cancel', $o2), [])->assertSessionHasErrors('reason');
        $this->post(route('admin.bookings.cancel', $o2), ['reason' => 'Pelanggan menghubungi'])->assertRedirect(route('admin.bookings.index'));
        $this->assertSame('cancelled', $o2->fresh()->status);
    }

    public function test_pos_lookup_walkin_payment_idempotency_and_pickup_term(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin);
        $b = $this->booking();

        $this->getJson(route('admin.pos.lookup', ['q' => strtolower($b->order_no)]))->assertJson(['found' => true, 'url' => route('admin.orders.show', $b)]);
        $this->getJson(route('admin.pos.lookup', ['q' => $b->pickup_code]))->assertJson(['found' => true]);
        $this->getJson(route('admin.pos.lookup', ['q' => 'https://x.test/lacak/'.$b->tracking_token]))->assertJson(['found' => true]);
        $this->getJson(route('admin.pos.lookup', ['q' => 'TIDAKADA']))->assertJson(['found' => false]);
        $this->getJson(route('admin.pos.customers', ['q' => 'Bu']))->assertOk()->assertJsonFragment(['name' => 'Budi']);

        // Tunai tanpa shift ditolak dan tidak membuat order.
        $before = Order::count();
        $this->post(route('admin.pos.store'), $this->posPayload())->assertSessionHasErrors('pay_method');
        $this->assertSame($before, Order::count());

        $this->post(route('admin.shifts.open'), ['opening_cash' => 50000, 'shift_no' => 1]);
        $payload = $this->posPayload();
        $res = $this->post(route('admin.pos.store'), $payload);
        $order = Order::where('idempotency_key', $payload['idempotency_key'])->firstOrFail();
        $res->assertRedirect(route('admin.orders.nota', ['order' => $order, 'print' => 1]));
        $this->assertSame('invoice_approved', $order->status);
        $this->assertSame('walk_in', $order->source);
        $this->assertSame(49600, $order->total);      // 6,2 kg x 8000 tanpa pembulatan
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(1, $order->payments()->where('method', 'cash')->count());

        // Kirim ulang (double submit) tidak membuat transaksi ganda.
        $this->post(route('admin.pos.store'), $payload)->assertRedirect(route('admin.orders.show', $order));
        $this->assertSame(1, Order::where('idempotency_key', $payload['idempotency_key'])->count());
        $this->assertSame(1, $order->payments()->count());

        // Harga dari browser tidak dipercaya & bayar saat pengambilan.
        $p2 = $this->posPayload(['payment_term' => 'on_pickup', 'pay_method' => null, 'source' => 'whatsapp', 'items' => [['variant_id' => $this->variant('jas')->id, 'qty' => '2', 'price' => 1]]]);
        $this->post(route('admin.pos.store'), $p2)->assertRedirect();
        $o2 = Order::where('idempotency_key', $p2['idempotency_key'])->firstOrFail();
        $this->assertSame(90000, $o2->total);
        $this->assertSame('on_pickup', $o2->payment_term);
        $this->assertSame('unpaid', $o2->payment_status);
        $this->get(route('admin.pos'))->assertOk()->assertSee('Shift 1 terbuka');
    }

    public function test_cancel_refund_workflow_shift_close_reports_customers(): void
    {
        $admin = $this->user('admin');
        $super = $this->user('super_admin');
        $this->actingAs($admin)->post(route('admin.shifts.open'), ['opening_cash' => 100000, 'shift_no' => 1]);
        $payload = $this->posPayload();
        $this->post(route('admin.pos.store'), $payload);
        $order = Order::where('idempotency_key', $payload['idempotency_key'])->firstOrFail();

        $this->post(route('admin.orders.cancel', $order), ['reason' => 'Pelanggan berubah pikiran'])->assertSessionHas('warning');
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->get(route('admin.refunds.index', ['perlu' => 1]))->assertOk()->assertSee('Perlu refund');

        $this->post(route('admin.refunds.store'), ['order_id' => $order->id, 'amount' => 999999, 'reason' => 'x'])->assertSessionHasErrors('amount');
        $this->post(route('admin.refunds.store'), ['order_id' => $order->id, 'amount' => 49600, 'reason' => 'Dibatalkan pelanggan']);
        $refund = Refund::firstOrFail();
        $this->get(route('admin.refunds.show', $refund))->assertOk()->assertDontSee('Keputusan Super Admin');
        $this->post(route('admin.refunds.decide', $refund), ['decision' => 'approve'])->assertForbidden();

        $this->actingAs($super);
        $this->post(route('admin.refunds.decide', $refund), ['decision' => 'approve'])->assertSessionHas('success');
        $this->post(route('admin.refunds.decide', $refund), ['decision' => 'reject', 'note' => 'x'])->assertSessionHasErrors('status'); // tidak bisa diproses ganda
        $this->post(route('admin.refunds.complete', $refund), ['method' => 'cash'])->assertSessionHasErrors('method');           // super belum buka shift
        $this->post(route('admin.shifts.open'), ['opening_cash' => 200000, 'shift_no' => 1]);
        $this->post(route('admin.refunds.complete', $refund), ['method' => 'cash'])->assertSessionHas('success');
        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->post(route('admin.refunds.complete', $refund), ['method' => 'cash'])->assertSessionHasErrors('status');

        // Shift: super admin hanya menutup shift sendiri; refund tunai mengurangi kas.
        $superShift = \App\Models\CashierShift::where('user_id', $super->id)->first();
        $this->post(route('admin.shifts.movement', $superShift), ['type' => 'out', 'amount' => 300000, 'description' => 'Terlalu besar'])->assertSessionHasErrors('amount');
        $this->post(route('admin.shifts.movement', $superShift), ['type' => 'in', 'amount' => 10000, 'description' => 'Tambah receh'])->assertSessionHas('success');
        $adminShift = \App\Models\CashierShift::where('user_id', $admin->id)->first();
        $this->get(route('admin.shifts.show', $adminShift))->assertOk();                                  // super melihat semua
        $this->post(route('admin.shifts.close', $adminShift), ['counted_cash' => 1])->assertForbidden();  // bukan pemilik
        $this->post(route('admin.shifts.close', $superShift), ['counted_cash' => 205000])->assertRedirect();
        $closed = $superShift->fresh();
        $this->assertSame(160400, (int) $closed->expected_cash);   // 200000 + 10000 - 49600
        $this->assertSame(44600, (int) $closed->difference);
        $this->actingAs($admin)->get(route('admin.shifts.show', $superShift))->assertForbidden();         // admin tak boleh melihat shift orang lain

        // Pembayaran & laporan: pendapatan bersih nol setelah refund.
        $this->actingAs($super)->get(route('admin.payments.index'))->assertOk()->assertSee($order->order_no);
        $this->get(route('admin.payments.index', ['sandbox' => 'yes', 'ganda' => 1]))->assertOk();
        $this->get(route('admin.reports.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))->assertOk()->assertSee('Rp0');

        // Pelanggan: tambah, ubah, hapus (tanpa pesanan), larangan untuk Pelanggan Umum & yang punya pesanan.
        $this->post(route('admin.customers.store'), ['name' => 'Rina', 'phone' => '0877000'])->assertRedirect();
        $rina = Customer::where('name', 'Rina')->firstOrFail();
        $this->post(route('admin.customers.store'), ['name' => 'Dobel', 'phone' => '0877000'])->assertSessionHasErrors('phone');
        $this->put(route('admin.customers.update', $rina), ['name' => 'Rina S', 'phone' => '0877000'])->assertRedirect();
        $this->assertSame('Rina S', $rina->fresh()->name);
        $this->delete(route('admin.customers.destroy', $order->customer))->assertSessionHas('error');
        $this->get(route('admin.customers.edit', Customer::generic()))->assertForbidden();
        $this->delete(route('admin.customers.destroy', Customer::generic()))->assertForbidden();
        $this->delete(route('admin.customers.destroy', $rina))->assertRedirect(route('admin.customers.index'));
        $this->assertNull(Customer::find($rina->id));
    }

    public function test_complaint_handling_and_cancellation_request(): void
    {
        $this->actingAs($this->user('admin'));
        $order = $this->booking();
        $c = Complaint::create(['ticket_no' => 'KP-9', 'type' => 'cancellation_request', 'order_id' => $order->id, 'name' => 'Budi', 'subject' => 'Batal', 'message' => 'Tolong batalkan']);
        $this->put(route('admin.complaints.update', $c), ['status' => 'resolved'])->assertSessionHasErrors('resolution');
        $this->put(route('admin.complaints.update', $c), ['status' => 'in_review', 'resolution' => 'Sedang dicek'])->assertSessionHas('success');
        $this->assertSame(auth()->id(), $c->fresh()->handled_by);
        $this->post(route('admin.complaints.cancel-order', $c))->assertRedirect();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('resolved', $c->fresh()->status);
        $this->get(route('admin.complaints.index', ['status' => 'resolved', 'q' => 'KP-9']))->assertOk()->assertSee('KP-9');
        $this->get(route('admin.orders.index', ['status' => 'cancelled', 'q' => $order->order_no, 'deadline' => 'late', 'sort' => 'total', 'dir' => 'asc']))->assertOk();
    }
}
