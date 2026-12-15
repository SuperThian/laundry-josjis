<?php

namespace Tests\Feature;

use App\Mail\OrderNotificationMail;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ServiceVariant;
use App\Models\User;
use App\Services\OrderService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Carbon::setTestNow('2026-12-16 10:00:00');   // Rabu
    }

    private function variant(string $service, string $speed = 'regular'): ServiceVariant
    {
        return ServiceVariant::whereHas('service', fn ($q) => $q->where('slug', $service))
            ->whereHas('speed', fn ($q) => $q->where('code', $speed))->firstOrFail();
    }

    private function guestOrder(array $extra = []): Order
    {
        return app(OrderService::class)->create($extra + [
            'name' => 'Budi Santoso', 'phone' => '081234567890', 'email' => 'budi@example.test',
            'arrival_at' => Carbon::parse('2026-12-16 13:00'),
            'items' => [['variant_id' => $this->variant('cuci-kering-setrika')->id, 'qty' => '3', 'addons' => []]],
        ], 'website');
    }

    public function test_public_pages_render_and_availability_endpoints(): void
    {
        foreach (['/', '/layanan', '/layanan/cuci-kering', '/layanan/jas', '/keranjang', '/kontak', '/lacak', '/masuk', '/daftar', '/lupa-password'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/layanan/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
        $this->get('/checkout')->assertRedirect(route('cart.index'));

        $this->getJson('/availability/slots?date=2026-12-16')->assertOk()->assertJsonPath('open', true)
            ->assertJsonMissing(['09:30'])->assertJsonFragment(['10:00']);
        $this->getJson('/availability/slots?date=2026-12-10')->assertJsonPath('open', false);
        $this->getJson('/availability/slots?date=2027-02-01')->assertJsonPath('open', false);

        $svc = $this->variant('cuci-kering')->service_id;
        $kilat = $this->variant('cuci-kering', 'kilat')->id;
        $res = $this->getJson("/availability?service_id={$svc}&date=2026-12-16&time=17:00")->assertOk()->json('variants');
        $byId = collect($res)->keyBy('id');
        $this->assertFalse($byId[$kilat]['available']);
        $this->assertNotEmpty($byId[$kilat]['reason']);
        $this->assertTrue($byId[$this->variant('cuci-kering')->id]['available']);
    }

    public function test_cart_checkout_booking_tracking_and_cancel_flow(): void
    {
        $reg = $this->variant('cuci-kering-setrika');
        $kilat = $this->variant('cuci-kering', 'kilat');
        $scent = \App\Models\Addon::where('code', 'pewangi-premium')->value('id');

        // Paket kilat ditolak bila jadwal datang melewati batas.
        $this->post('/keranjang', ['variant_id' => $kilat->id, 'qty' => '5', 'arrival_date' => '2026-12-16', 'arrival_time' => '17:00'])
            ->assertSessionHasErrors('variant_id');
        // Harga dari browser tidak dipercaya; add-on tak kompatibel ditolak.
        $this->post('/keranjang', ['variant_id' => $this->variant('jas')->id, 'qty' => '1', 'addons' => [\App\Models\Addon::where('code', 'setrika-uap')->value('id') => 1]])
            ->assertSessionHasErrors();
        $this->post('/keranjang', ['variant_id' => $reg->id, 'qty' => '0.2'])->assertSessionHasErrors('qty');

        $this->post('/keranjang', ['variant_id' => $reg->id, 'qty' => '3', 'addons' => [$scent => 1], 'arrival_date' => '2026-12-16', 'arrival_time' => '13:00'])
            ->assertRedirect(route('cart.index'));
        $this->post('/keranjang', ['variant_id' => $reg->id, 'qty' => '3'])->assertRedirect();   // digabung
        $this->assertCount(1, session('cart'));

        $this->get('/keranjang')->assertOk()->assertSee('Rp48.000')->assertSee('Rp5.000');
        $this->put("/keranjang/{$reg->id}", ['qty' => '4'])->assertSessionHasNoErrors();
        $this->get('/keranjang')->assertSee('Rp40.000')->assertSee('minimal 5 kg');
        $this->put("/keranjang/{$reg->id}", ['qty' => '6'])->assertSessionHasNoErrors();
        $this->get('/keranjang')->assertSee('Rp53.000');   // 6 kg x 8000 + premium 5000
        $this->put('/keranjang/jadwal', ['arrival_date' => '2026-12-16', 'arrival_time' => '23:00'])->assertSessionHasErrors('arrival_date');
        $this->get('/checkout')->assertOk()->assertSee('name="idempotency_key"', false)->assertDontSee('Alamat');

        $payload = ['name' => 'Budi', 'phone' => '081234567890', 'email' => 'budi@example.test', 'arrival_date' => '2026-12-16', 'arrival_time' => '13:00', 'idempotency_key' => 'abc-123', 'payment_term' => 'on_pickup'];
        $this->post('/checkout', ['phone' => 'x'] + $payload)->assertSessionHasErrors('phone');
        $resp = $this->post('/checkout', $payload);
        $order = Order::firstOrFail();
        $resp->assertRedirect(route('booking.success', $order->tracking_token));
        $this->assertSame(53000, $order->estimated_total);
        $this->assertSame('on_pickup', $order->payment_term);
        $this->assertNull($order->customer->user_id);
        $this->assertEmpty(session('cart', []));

        $this->get(route('booking.success', $order->tracking_token))->assertOk()->assertSee($order->order_no)->assertSee($order->pickup_code)->assertSee('<svg', false);
        $this->post('/checkout', $payload);   // idempotent / keranjang kosong: tidak membuat order kedua
        $this->assertSame(1, Order::count());

        $this->get(route('tracking.show', $order->tracking_token))->assertOk()->assertSee('B***')->assertDontSee('081234567890')->assertSee('Batalkan pesanan');
        $this->get(route('invoice.show', $order->tracking_token))->assertOk()->assertSee('ESTIMASI');
        $this->get('/t/'.str_repeat('x', 40))->assertNotFound();

        $this->post('/lacak', ['order_no' => $order->order_no, 'pickup_code' => 'SALAH1'])->assertSessionHasErrors('order_no');
        $this->post('/lacak', ['order_no' => strtolower($order->order_no), 'pickup_code' => $order->pickup_code])->assertRedirect(route('tracking.show', $order->tracking_token));
        $this->post('/lacak', ['token' => url('/t/'.$order->tracking_token)])->assertRedirect(route('tracking.show', $order->tracking_token));

        $this->post(route('tracking.complaint', $order->tracking_token), ['type' => 'complaint', 'subject' => 'Tanya', 'message' => 'Mohon info status cucian saya.'])->assertSessionHasNoErrors();
        $this->post('/kontak', ['name' => 'Ani', 'subject' => 'Saran', 'message' => 'Tambahkan layanan sepatu ya.'])->assertRedirect(route('pages.contact'));
        $this->assertSame(2, Complaint::count());
        $this->assertSame($order->id, Complaint::where('subject', 'Tanya')->value('order_id'));

        $this->post(route('tracking.cancel', $order->tracking_token), [])->assertSessionHasErrors('reason');
        $this->post(route('tracking.cancel', $order->tracking_token), ['reason' => 'Berubah rencana'])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->get(route('tracking.show', $order->tracking_token))->assertOk()->assertSee('Berubah rencana');
    }

    public function test_invoice_approval_online_payment_and_midtrans_webhook(): void
    {
        $os = app(OrderService::class);
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('admin');
        $order = $this->guestOrder();
        $os->confirm($order, $admin);
        $os->receive($order, $admin);
        $os->recordWeights($order, [$order->items()->first()->id => '6.4'], $admin);
        $url = route('tracking.show', $order->tracking_token);

        $this->get($url)->assertOk()->assertSee('Setujui invoice')->assertSee('Rp51.200');
        $this->postJson(route('tracking.pay', $order->tracking_token))->assertStatus(422);   // belum disetujui
        $this->post(route('tracking.approve', $order->tracking_token))->assertRedirect($url);
        $this->assertSame('invoice_approved', $order->fresh()->status);
        $this->get(route('invoice.show', $order->tracking_token))->assertOk()->assertSee('INVOICE');

        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'snap-xyz', 'redirect_url' => 'x'], 201)]);
        $this->get($url)->assertOk()->assertSee('Bayar sekarang')->assertSee('snap.js', false);
        $this->postJson(route('tracking.pay', $order->tracking_token))->assertOk()->assertJson(['token' => 'snap-xyz', 'client_key' => 'SB-Mid-client-TESTKEY']);

        $p = $order->payments()->first();
        $key = config('services.midtrans.server_key');
        $body = ['order_id' => $p->midtrans_order_id, 'status_code' => '200', 'gross_amount' => '51200.00', 'transaction_status' => 'settlement', 'payment_type' => 'qris'];
        $this->postJson('/midtrans/notification', $body + ['signature_key' => 'palsu'])->assertStatus(403);
        $this->assertNotSame('paid', $order->fresh()->payment_status);
        $this->postJson('/midtrans/notification', $body + ['signature_key' => hash('sha512', $p->midtrans_order_id.'200'.'51200.00'.$key)])->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->get($url)->assertOk()->assertSee('sudah diterima');

        // Staf dengan izin diarahkan ke back office bila rutenya ada.
        $this->actingAs($admin)->get($url)->assertStatus(\Illuminate\Support\Facades\Route::has('admin.orders.show') ? 302 : 200);
    }

    public function test_auth_register_login_captcha_account_and_claim(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->post('/daftar', ['name' => 'Sari', 'email' => 'sari@example.test', 'phone' => '081111111', 'password' => 'rahasia123', 'password_confirmation' => 'beda'])->assertSessionHasErrors('password');
        $guest = $this->guestOrder(['email' => 'sari@example.test', 'phone' => '081111111']);
        $this->post('/daftar', ['name' => 'Sari', 'email' => 'sari@example.test', 'phone' => '081111111', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])->assertRedirect(route('home'));
        $user = User::where('email', 'sari@example.test')->firstOrFail();
        $this->assertTrue($user->hasRole('customer'));
        $this->assertSame($user->id, Customer::where('user_id', $user->id)->value('user_id'));
        $this->assertNotSame($user->customer->id, $guest->fresh()->customer_id);   // tidak ditautkan otomatis

        $this->get('/akun/pesanan')->assertOk()->assertDontSee($guest->order_no);
        $this->post('/akun/klaim', ['order_no' => $guest->order_no, 'pickup_code' => 'SALAH1'])->assertSessionHasErrors('order_no');
        $this->post('/akun/klaim', ['order_no' => $guest->order_no, 'pickup_code' => $guest->pickup_code])->assertRedirect(route('account.orders.show', $guest->tracking_token));
        $this->get('/akun/pesanan')->assertOk()->assertSee($guest->order_no);
        $this->get(route('account.orders.show', $guest->tracking_token))->assertOk()->assertSee('Batalkan pesanan');

        $other = $this->guestOrder(['phone' => '0899']);
        $this->get(route('account.orders.show', $other->tracking_token))->assertNotFound();
        $this->post(route('account.orders.cancel', $other->tracking_token), ['reason' => 'x'])->assertForbidden();
        $this->post(route('account.orders.cancel', $guest->tracking_token), ['reason' => 'Batal saja'])->assertRedirect();
        $this->assertSame('cancelled', $guest->fresh()->status);

        $this->get('/akun/profil')->assertOk();
        $this->put('/akun/profil', ['name' => 'Sari B', 'phone' => '081111111', 'email' => 'baru@example.test'])->assertSessionHasErrors('current_password');
        $this->put('/akun/profil', ['name' => 'Sari B', 'phone' => '081111111', 'email' => 'sari@example.test'])->assertSessionHasNoErrors();
        $this->put('/akun/password', ['current_password' => 'rahasia123', 'password' => 'passbaru123', 'password_confirmation' => 'passbaru123'])->assertSessionHasNoErrors();
        $this->post('/keluar')->assertRedirect(route('home'));
        $this->get('/akun/pesanan')->assertRedirect(route('login'));

        // Login: password baru, last_login_at, akun nonaktif ditolak.
        $this->post('/masuk', ['email' => 'sari@example.test', 'password' => 'passbaru123'])->assertRedirect();
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->post('/keluar');
        $user->update(['is_active' => false]);
        $this->post('/masuk', ['email' => 'sari@example.test', 'password' => 'passbaru123'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $user->update(['is_active' => true]);

        // Staf diarahkan ke dashboard admin.
        $staff = User::factory()->create(['is_active' => true, 'password' => 'staffpass1']);
        $staff->assignRole('admin');
        $this->post('/masuk', ['email' => $staff->email, 'password' => 'staffpass1'])->assertRedirect(\Illuminate\Support\Facades\Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin'));
        $this->post('/keluar');

        // Turnstile wajib di register, dan di login setelah 3 kali gagal.
        config(['services.turnstile.enabled' => true, 'services.turnstile.secret_key' => 'x']);
        $this->post('/daftar', ['name' => 'Z', 'email' => 'z@example.test', 'phone' => '0812345678', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])->assertSessionHasErrors('cf-turnstile-response');
        for ($i = 0; $i < 3; $i++) {
            $this->post('/masuk', ['email' => 'sari@example.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        }
        $this->post('/masuk', ['email' => 'sari@example.test', 'password' => 'passbaru123'])->assertSessionHasErrors('cf-turnstile-response');
        $this->assertGuest();
    }

    public function test_password_reset_is_generic_and_works(): void
    {
        $u = User::factory()->create(['email' => 'lupa@example.test', 'is_active' => true]);
        $this->post('/lupa-password', ['email' => 'lupa@example.test'])->assertSessionHas('status');
        $generic = session('status');
        $this->post('/lupa-password', ['email' => 'tidakada@example.test'])->assertSessionHas('status', $generic);

        $token = \Illuminate\Support\Facades\Password::createToken($u);
        $this->get(route('password.reset', $token).'?email=lupa@example.test')->assertOk();
        $this->post('/reset-password', ['token' => 'salah', 'email' => 'lupa@example.test', 'password' => 'barubaru123', 'password_confirmation' => 'barubaru123'])->assertSessionHasErrors('email');
        $this->post('/reset-password', ['token' => $token, 'email' => 'lupa@example.test', 'password' => 'barubaru123', 'password_confirmation' => 'barubaru123'])->assertRedirect(route('login'));
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('barubaru123', $u->fresh()->password));
    }

    public function test_all_emails_render(): void
    {
        $order = $this->guestOrder();
        foreach (array_keys(\App\Services\Notifier::KINDS) as $kind) {
            $html = (new OrderNotificationMail($order->id, $kind))->render();
            $this->assertStringContainsString($order->order_no, $html, $kind);
            $this->assertStringContainsString(route('tracking.show', $order->tracking_token), $html, $kind);
            $this->assertStringContainsString('Laundry', $html);
        }
        $html = view('emails.reset', ['url' => 'https://example.test/reset/abc', 'name' => 'Sari'])->render();
        $this->assertStringContainsString('https://example.test/reset/abc', $html);
    }
}
