<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\ServiceVariant;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private PricingService $pricing,
        private ScheduleService $schedule,
    ) {}

    // ------------------------------------------------------------------ helpers

    private function fail(string $msg, string $field = 'order'): never
    {
        throw ValidationException::withMessages([$field => $msg]);
    }

    public function history(Order $o, string $to, ?string $note = null, ?User $by = null, ?OrderItem $item = null, ?string $from = null): void
    {
        OrderStatusHistory::create([
            'order_id' => $o->id,
            'order_item_id' => $item?->id,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
            'user_id' => $by?->id ?? auth()->id(),
        ]);
    }

    private function setStatus(Order $o, string $to, ?string $note = null, ?User $by = null): void
    {
        $from = $o->status;
        $o->status = $to;
        $o->save();
        $this->history($o, $to, $note, $by, null, $from);
    }

    private function uniqueCode(string $column, callable $make): string
    {
        do {
            $c = $make();
        } while (Order::where($column, $c)->exists());

        return $c;
    }

    public function newOrderNo(): string
    {
        return $this->uniqueCode('order_no', fn () => 'LJ'.now()->format('ymd').'-'.strtoupper(Str::random(5)));
    }

    public function findCustomer(array $d, ?User $user): Customer
    {
        if ($user && $user->customer) {
            return $user->customer;
        }
        if (! empty($d['customer_id'])) {
            return Customer::findOrFail($d['customer_id']);
        }
        $phone = $d['phone'] ?? null;
        $name = trim((string) ($d['name'] ?? ''));
        if (! $phone && $name === '') {
            return Customer::generic();
        }
        // Identitas tamu (tanpa akun) per nomor HP; TIDAK pernah ditautkan otomatis ke akun terdaftar.
        $c = $phone ? Customer::whereNull('user_id')->where('is_generic', false)->where('phone', $phone)->first() : null;
        if ($c) {
            $c->update(array_filter(['name' => $name ?: null, 'email' => $d['email'] ?? null]));

            return $c;
        }

        return Customer::create(['name' => $name ?: 'Pelanggan', 'phone' => $phone, 'email' => $d['email'] ?? null]);
    }

    // ------------------------------------------------------------------ creation

    /**
     * Buat order.
     *
     * $data: name, phone, email, notes, items[] (variant_id, qty, addons[id=>qty]), arrival_at (Carbon|null),
     *        customer_id, payment_term, idempotency_key, actuals (variant_id => qty aktual; hanya mode direct)
     *
     * Mode booking (arrival_at ada): website/whatsapp -> menunggu konfirmasi / kedatangan.
     * Mode direct (tanpa arrival_at): walk-in/POS -> langsung diterima; bila `actuals` ada langsung ditimbang,
     *                                  invoice diterbitkan & disetujui di kasir.
     */
    public function create(array $data, string $source, ?User $actor = null, ?User $customerUser = null): Order
    {
        if (! empty($data['idempotency_key']) && ($dup = Order::where('idempotency_key', $data['idempotency_key'])->first())) {
            return $dup;
        }

        $arrival = $data['arrival_at'] ?? null;
        $direct = $arrival === null;
        $items = $this->pricing->quote($data['items'] ?? []);
        if (! $items) {
            $this->fail('Pilih minimal satu layanan.', 'items');
        }

        $checkAt = $direct ? now() : Carbon::instance($arrival);
        foreach ($items as $it) {
            $r = $this->schedule->check($it['variant'], $checkAt, allowPast: $direct);
            if (! $r['available']) {
                $this->fail($it['snapshot']['service_name'].' ('.$it['snapshot']['speed_name'].'): '.$r['reason'], 'items');
            }
        }

        $order = DB::transaction(function () use ($data, $source, $actor, $customerUser, $items, $arrival, $direct) {
            $customer = $this->findCustomer($data, $customerUser);
            $name = trim((string) ($data['name'] ?? '')) ?: $customer->name;
            $totals = PricingService::totals($items);
            $term = in_array($data['payment_term'] ?? 'now', ['now', 'on_pickup'], true) ? ($data['payment_term'] ?? 'now') : 'now';

            $order = Order::create([
                'order_no' => $this->newOrderNo(),
                'tracking_token' => Str::random(40),
                'pickup_code' => $this->uniqueCode('pickup_code', fn () => strtoupper(Str::random(6))),
                'source' => $source,
                'status' => $direct ? 'received' : ($source === 'website' && ! Setting::bool('auto_confirm_bookings') ? 'pending_confirmation' : 'awaiting_arrival'),
                'payment_status' => 'unpaid',
                'payment_term' => $term,
                'customer_id' => $customer->id,
                'customer_name' => $name,
                'customer_phone' => ($data['phone'] ?? null) ?: $customer->phone,
                'customer_email' => ($data['email'] ?? null) ?: $customer->email,
                'arrival_at' => $arrival,
                'notes' => $data['notes'] ?? null,
                'estimated_total' => $totals['total'],
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'created_by' => $actor?->id,
                'received_at' => $direct ? now() : null,
                'received_by' => $direct ? $actor?->id : null,
            ]);

            $this->storeItems($order, $items);
            $this->history($order, $order->status, $direct ? 'Transaksi dibuat dari kasir' : 'Booking dibuat', $actor);
            ActivityLog::record('order.created', $order, 'Order '.$order->order_no.' ('.$source.')');

            return $order;
        });

        if ($direct && ! empty($data['actuals'])) {
            $order = $this->recordWeights($order, $data['actuals'], $actor, null, true);
            $order = $this->approveInvoice($order, 'counter', $actor);
        }

        Notifier::order($order, 'booking_created');

        return $order->fresh(['items.addons', 'items.steps']);
    }

    private function storeItems(Order $order, array $items): void
    {
        foreach ($items as $it) {
            $p = $it['priced'];
            $row = $order->items()->create($it['snapshot'] + [
                'estimated_qty' => $it['estimated_qty'],
                'line_total' => $p['line_total'],
                'addons_total' => $p['addons_total'],
                'notes' => $it['notes'],
            ]);
            $this->storeAddons($row, $p['addons']);
            foreach ($it['variant']->service->steps as $s) {
                $row->steps()->create(['code' => $s->code, 'name' => $s->name, 'sort_order' => $s->sort_order]);
            }
        }
    }

    private function storeAddons(OrderItem $row, array $addons): void
    {
        $row->addons()->delete();
        foreach ($addons as $a) {
            $row->addons()->create([
                'addon_id' => $a['addon_id'], 'name' => $a['name'], 'unit' => $a['unit'],
                'unit_price' => $a['unit_price'], 'qty' => $a['qty'], 'total' => $a['total'],
            ]);
        }
    }

    /** Hitung ulang seluruh item dari snapshot. $final=true memakai berat aktual & mengisi total final. */
    public function reprice(Order $o, bool $final, ?array $addonSelections = null): Order
    {
        $o->load('items.addons', 'items.service');
        $items = [];
        foreach ($o->items as $row) {
            $sel = $addonSelections[$row->id] ?? null;
            if ($sel !== null) {
                $row->service ?? $this->fail('Layanan sudah tidak tersedia.');
                $inputs = $this->pricing->resolveAddons($row->service, $sel);
            } else {
                $inputs = $row->addons->map(fn ($a) => [
                    'addon_id' => $a->addon_id, 'name' => $a->name, 'unit' => $a->unit,
                    'unit_price' => (int) $a->unit_price, 'qty' => $a->qty,
                ])->all();
            }
            $items[] = [
                'row' => $row,
                'snapshot' => [
                    'price_unit' => $row->price_unit, 'unit_price' => (int) $row->unit_price,
                    'min_qty' => $row->min_qty, 'rounding_step' => $row->rounding_step,
                ],
                'addon_inputs' => $inputs,
                'qty' => $final ? (string) ($row->actual_qty ?? $row->estimated_qty) : (string) $row->estimated_qty,
            ];
        }
        $items = $this->pricing->priceAll($items, 'qty');

        foreach ($items as $it) {
            $p = $it['priced'];
            $it['row']->update([
                'billed_qty' => $final ? $p['billed_qty'] : $it['row']->billed_qty,
                'line_total' => $p['line_total'],
                'addons_total' => $p['addons_total'],
            ]);
            $this->storeAddons($it['row'], $p['addons']);
        }
        $t = PricingService::totals($items);
        if ($final) {
            $o->update(['subtotal' => $t['subtotal'], 'addons_total' => $t['addons_total'], 'total' => $t['total'], 'estimated_total' => $t['total']]);
        } else {
            $o->update(['estimated_total' => $t['total']]);
        }

        return $o->refresh();
    }

    // ------------------------------------------------------------------ flow

    public function confirm(Order $o, ?User $by = null): Order
    {
        if ($o->status !== 'pending_confirmation') {
            $this->fail('Booking tidak berstatus menunggu konfirmasi.');
        }
        $this->setStatus($o, 'awaiting_arrival', 'Booking dikonfirmasi', $by);
        Notifier::order($o, 'booking_confirmed');

        return $o;
    }

    /** Terima cucian: konversi booking menjadi penerimaan pada order yang sama (tanpa membuat order baru). */
    public function receive(Order $o, ?User $by = null): Order
    {
        return DB::transaction(function () use ($o, $by) {
            $o = Order::lockForUpdate()->findOrFail($o->id);
            if (! in_array($o->status, ['pending_confirmation', 'awaiting_arrival', 'no_show'], true)) {
                $this->fail('Order ini tidak dapat diterima pada status '.$o->status_label.'.');
            }
            $this->assertItemsAvailableNow($o);
            $from = $o->status;
            $o->update(['status' => 'received', 'received_at' => now(), 'received_by' => $by?->id, 'no_show_at' => null]);
            $this->history($o, 'received', 'Cucian diterima di outlet', $by, null, $from);

            return $o;
        });
    }

    /** Pastikan semua paket masih dapat selesai bila diterima sekarang (same-day, jam operasional, aktif). */
    public function assertItemsAvailableNow(Order $o): void
    {
        $o->loadMissing('items.variant.service', 'items.variant.speed');
        foreach ($o->items as $it) {
            if ($it->status === 'cancelled') {
                continue;
            }
            if (! $it->variant) {
                $this->fail($it->service_name.': paket sudah tidak tersedia. Ubah paket atau batalkan pesanan.');
            }
            // Penutupan sementara hanya berlaku untuk booking baru, bukan pesanan yang sudah ada.
            $r = $this->schedule->check($it->variant, now(), true, true);
            if (! $r['available']) {
                $this->fail($it->service_name.' ('.$it->speed_name.'): '.$r['reason'].' Tawarkan perubahan paket kepada pelanggan atau batalkan pesanan.');
            }
        }
    }

    /**
     * Catat berat/jumlah aktual, hitung ulang di server, terbitkan invoice final.
     *
     * @param  array<int,string|float>  $actuals  order_item_id => qty (atau service_variant_id => qty bila $keyedByVariant)
     * @param  array<int,array<int,int>>|null  $addonSelections  order_item_id => [addon_id => qty]
     */
    public function recordWeights(Order $o, array $actuals, ?User $by = null, ?array $addonSelections = null, bool $keyedByVariant = false): Order
    {
        return DB::transaction(function () use ($o, $actuals, $by, $addonSelections, $keyedByVariant) {
            $o = Order::lockForUpdate()->findOrFail($o->id);
            if (! in_array($o->status, ['received', 'weighing'], true)) {
                $this->fail('Penimbangan hanya dapat dilakukan setelah cucian diterima dan sebelum invoice disetujui.');
            }
            $o->load('items');
            $this->assertItemsAvailableNow($o);

            foreach ($o->items as $it) {
                $key = $keyedByVariant ? $it->service_variant_id : $it->id;
                if (! array_key_exists($key, $actuals)) {
                    $this->fail('Berat/jumlah aktual untuk '.$it->service_name.' belum diisi.', 'actuals');
                }
                $q = PricingService::normQty($actuals[$key]);
                if (bccomp($q, '0', 2) <= 0) {
                    $this->fail('Berat/jumlah aktual '.$it->service_name.' harus lebih dari 0.', 'actuals');
                }
                $it->update(['actual_qty' => $q]);
            }

            $o = $this->reprice($o, true, $addonSelections);
            $o->update(['weighed_at' => now()]);

            // Invoice lama (jika ada) dibatalkan; terbitkan yang baru.
            $prev = $o->invoices()->count();
            $o->invoices()->where('status', '!=', 'void')->update(['status' => 'void']);
            $o->load('items.addons');
            Invoice::create([
                'order_id' => $o->id,
                'invoice_no' => 'INV-'.$o->order_no.($prev ? '-R'.$prev : ''),
                'status' => 'issued',
                'subtotal' => $o->subtotal,
                'addons_total' => $o->addons_total,
                'total' => $o->total,
                'snapshot' => $this->invoiceSnapshot($o),
                'issued_at' => now(),
                'issued_by' => $by?->id,
            ]);

            if ($o->status !== 'weighing') {
                $this->setStatus($o, 'weighing', 'Penimbangan selesai, invoice diterbitkan', $by);
            } else {
                $this->history($o, 'weighing', 'Penimbangan diperbarui, invoice diterbitkan ulang', $by, null, 'weighing');
            }
            ActivityLog::record('order.weighed', $o, 'Invoice final '.$o->order_no.' Rp'.number_format($o->total, 0, ',', '.'));

            return $o;
        });
    }

    private function invoiceSnapshot(Order $o): array
    {
        return [
            'customer' => ['name' => $o->customer_name, 'phone' => $o->customer_phone, 'email' => $o->customer_email],
            'items' => $o->items->map(fn ($i) => [
                'service' => $i->service_name, 'speed' => $i->speed_name, 'unit' => $i->price_unit,
                'unit_price' => $i->unit_price, 'estimated_qty' => $i->estimated_qty, 'actual_qty' => $i->actual_qty,
                'billed_qty' => $i->billed_qty, 'line_total' => $i->line_total,
                'addons' => $i->addons->map(fn ($a) => ['name' => $a->name, 'unit' => $a->unit, 'unit_price' => $a->unit_price, 'qty' => $a->qty, 'total' => $a->total])->all(),
            ])->all(),
        ];
    }

    /** Setujui invoice final (pelanggan online atau konfirmasi di kasir). Menghitung deadline aktual. */
    public function approveInvoice(Order $o, string $method = 'counter', ?User $by = null): Order
    {
        $o = DB::transaction(function () use ($o, $method, $by) {
            $o = Order::lockForUpdate()->findOrFail($o->id);
            if ($o->status !== 'weighing') {
                $this->fail('Invoice belum diterbitkan atau sudah disetujui.');
            }
            $invoice = $o->invoices()->where('status', 'issued')->first();
            if (! $invoice) {
                $this->fail('Tidak ada invoice yang menunggu persetujuan.');
            }
            $now = now();
            $o->load('items');
            $latest = null;
            foreach ($o->items as $it) {
                $d = $this->schedule->deadline($it->speed_kind, $it->duration_hours, $now);
                if (! $d['feasible']) {
                    $this->fail($it->service_name.' ('.$it->speed_name.') tidak dapat selesai hari ini. Tawarkan perubahan paket atau batalkan pesanan.');
                }
                $it->update(['deadline_at' => $d['deadline']]);
                $latest = $latest === null || $d['deadline']->gt($latest) ? $d['deadline'] : $latest;
            }
            $invoice->update(['status' => 'approved', 'approved_at' => $now, 'approval_method' => $method]);
            $o->update(['invoice_approved_at' => $now, 'deadline_at' => $latest]);
            $this->setStatus($o, 'invoice_approved', 'Invoice disetujui ('.($method === 'customer_online' ? 'pelanggan online' : 'di kasir').')', $by);

            return $o;
        });
        Notifier::order($o, 'invoice_issued');

        return $o;
    }

    /** Ubah paket sebuah item (dengan persetujuan pelanggan). Invoice yang ada dibatalkan & perlu ditimbang ulang. */
    public function changeItemVariant(Order $o, OrderItem $item, ServiceVariant $new, ?User $by = null): Order
    {
        return DB::transaction(function () use ($o, $item, $new, $by) {
            $o = Order::lockForUpdate()->findOrFail($o->id);
            if (! in_array($o->status, ['pending_confirmation', 'awaiting_arrival', 'no_show', 'received', 'weighing', 'invoice_approved'], true)) {
                $this->fail('Paket tidak dapat diubah setelah produksi dimulai.');
            }
            if ($item->order_id !== $o->id || $new->service_id !== $item->service_id) {
                $this->fail('Paket pengganti harus berasal dari layanan yang sama.');
            }
            $at = $o->isPreArrival() && $o->arrival_at ? $o->arrival_at : now();
            $r = $this->schedule->check($new, $at, true);
            if (! $r['available']) {
                $this->fail($r['reason']);
            }
            $item->update($this->pricing->snapshot($new) + ['deadline_at' => null]);
            $o->invoices()->where('status', '!=', 'void')->update(['status' => 'void']);
            $this->reprice($o->refresh(), false);
            if (in_array($o->status, ['weighing', 'invoice_approved'], true)) {
                $o->update(['invoice_approved_at' => null, 'deadline_at' => null, 'weighed_at' => null]);
                $this->setStatus($o, 'received', 'Paket diubah, timbang ulang untuk menerbitkan invoice baru', $by);
            } else {
                $this->history($o, $o->status, 'Paket '.$item->service_name.' diubah menjadi '.$new->speed->name, $by, $item, $o->status);
            }
            ActivityLog::record('order.variant_changed', $o, $item->service_name.' → '.$new->speed->name);

            return $o;
        });
    }

    // ------------------------------------------------------------------ production

    public function startProduction(Order $o, ?User $by = null): Order
    {
        return DB::transaction(function () use ($o, $by) {
            $o = Order::lockForUpdate()->findOrFail($o->id);
            if ($o->status !== 'invoice_approved') {
                $this->fail('Produksi hanya dapat dimulai setelah invoice disetujui.');
            }
            $o->load('items.steps');
            foreach ($o->items as $it) {
                $it->update(['status' => 'in_production']);
                $first = $it->steps->first();
                if ($first) {
                    $first->update(['status' => 'in_progress', 'started_at' => now()]);
                } else {
                    $it->update(['status' => 'ready', 'ready_at' => now()]);
                }
            }
            $this->setStatus($o, 'in_production', 'Produksi dimulai', $by);

            return $this->syncProduction($o, $by);
        });
    }

    /** Selesaikan tahap berjalan sebuah item dan mulai tahap berikutnya. */
    public function completeStep(OrderItem $item, ?User $by = null): Order
    {
        return DB::transaction(function () use ($item, $by) {
            $o = Order::lockForUpdate()->findOrFail($item->order_id);
            $item = $o->items()->with('steps')->findOrFail($item->id);
            if (! in_array($o->status, ['in_production', 'quality_control', 'packing'], true) || $item->status !== 'in_production') {
                $this->fail('Item tidak sedang dalam produksi.');
            }
            $cur = $item->steps->firstWhere('status', 'in_progress');
            if (! $cur) {
                $this->fail('Tidak ada tahapan yang sedang berjalan.');
            }
            $cur->update(['status' => 'done', 'completed_at' => now(), 'done_by' => $by?->id]);
            $this->history($o, $o->status, 'Tahap '.$cur->name.' selesai: '.$item->service_name, $by, $item, $o->status);
            $next = $item->steps->firstWhere('status', 'pending');
            if ($next) {
                $next->update(['status' => 'in_progress', 'started_at' => now()]);
            } else {
                $item->update(['status' => 'ready', 'ready_at' => now()]);
            }

            return $this->syncProduction($o, $by);
        });
    }

    /** Turunkan status order dari kondisi item-item produksi. */
    public function syncProduction(Order $o, ?User $by = null): Order
    {
        $o->load('items.steps');
        $open = $o->items->whereNotIn('status', ['ready', 'done', 'cancelled']);
        if ($open->isEmpty()) {
            if ($o->status !== 'ready_for_pickup') {
                $o->update(['ready_at' => now()]);
                $this->setStatus($o, 'ready_for_pickup', 'Seluruh cucian siap diambil', $by);
                Notifier::order($o, 'ready_for_pickup');
            }

            return $o;
        }
        $codes = $open->map(fn ($i) => $i->steps->firstWhere('status', 'in_progress')?->code)->unique()->values();
        $new = 'in_production';
        if ($codes->count() === 1 && $codes->first() === 'qc') {
            $new = 'quality_control';
        } elseif ($codes->count() === 1 && $codes->first() === 'packing') {
            $new = 'packing';
        }
        if ($o->status !== $new) {
            $this->setStatus($o, $new, null, $by);
        }

        return $o;
    }

    // ------------------------------------------------------------------ pickup

    /** Serah terima. Wajib lunas. Verifikasi dengan kode pengambilan atau verifikasi identitas (nota hilang). */
    public function handOver(Order $o, array $d, ?User $by = null): Order
    {
        return DB::transaction(function () use ($o, $d, $by) {
            $o = Order::lockForUpdate()->findOrFail($o->id);
            if ($o->status !== 'ready_for_pickup') {
                $this->fail('Cucian belum siap diambil.');
            }
            $codeOk = ! empty($d['pickup_code']) && hash_equals($o->pickup_code, strtoupper(trim($d['pickup_code'])));
            $idOk = ! empty($d['identity_verified']) && ! empty(trim((string) ($d['note'] ?? '')));
            if (! $codeOk && ! $idOk) {
                $this->fail('Kode pengambilan tidak valid. Jika nota hilang, centang verifikasi identitas dan isi catatan.', 'pickup_code');
            }
            if ($o->balance > 0) {
                $this->fail('Tagihan belum lunas (sisa Rp'.number_format($o->balance, 0, ',', '.').'). Catat pembayaran terlebih dahulu.', 'payment');
            }
            $o->items()->where('status', '!=', 'cancelled')->update(['status' => 'done']);
            $o->update([
                'picked_up_at' => now(), 'completed_at' => now(), 'handed_over_by' => $by?->id,
                'picked_up_by_name' => ($d['receiver_name'] ?? null) ?: $o->customer_name,
                'pickup_note' => ($d['note'] ?? null) ?: ($codeOk ? null : 'Verifikasi identitas'),
            ]);
            $this->setStatus($o, 'completed', 'Cucian diserahkan kepada '.(($d['receiver_name'] ?? null) ?: $o->customer_name).($codeOk ? '' : ' (verifikasi identitas)'), $by);
            ActivityLog::record('order.handed_over', $o, 'Serah terima '.$o->order_no);

            return $o;
        });
    }

    // ------------------------------------------------------------------ cancel / no show

    /**
     * @param  string  $actorType  customer | admin | system
     * @return bool true bila order sudah dibayar dan perlu pengajuan refund
     */
    public function cancel(Order $o, string $reason, string $actorType = 'admin', ?User $by = null): bool
    {
        $needsRefund = DB::transaction(function () use ($o, $reason, $actorType, $by) {
            $o = Order::lockForUpdate()->findOrFail($o->id);
            $allowed = $actorType === 'customer' ? Order::PRE_ARRIVAL : Order::CANCELLABLE_BY_ADMIN;
            if (! in_array($o->status, $allowed, true)) {
                $this->fail($actorType === 'customer'
                    ? 'Pesanan tidak dapat dibatalkan mandiri. Silakan ajukan permintaan pembatalan atau hubungi outlet.'
                    : 'Pesanan yang sudah diproses atau selesai tidak dapat dibatalkan.');
            }
            $o->items()->update(['status' => 'cancelled']);
            $o->update(['cancelled_at' => now(), 'cancel_reason' => $reason, 'cancelled_by_type' => $actorType]);
            $this->setStatus($o, 'cancelled', 'Dibatalkan: '.$reason, $by);
            $o->invoices()->where('status', '!=', 'void')->update(['status' => 'void']);
            ActivityLog::record('order.cancelled', $o, $o->order_no.' dibatalkan ('.$actorType.'): '.$reason);
            Notifier::order($o, 'cancelled');

            return $o->net_paid > 0;
        });

        return $needsRefund;
    }

    public function markNoShow(Order $o, ?User $by = null): bool
    {
        return DB::transaction(function () use ($o, $by) {
            $o = Order::lockForUpdate()->findOrFail($o->id);
            if (! $o->isPreArrival()) {
                return false;
            }
            $o->update(['no_show_at' => now()]);
            $this->setStatus($o, 'no_show', 'Pelanggan tidak datang setelah toleransi '.$this->schedule->toleranceMinutes().' menit', $by);

            return true;
        });
    }

    /** Ubah jadwal kedatangan booking (validasi ulang ketersediaan paket). */
    public function reschedule(Order $o, Carbon $arrival, ?User $by = null): Order
    {
        return DB::transaction(function () use ($o, $arrival, $by) {
            $o = Order::lockForUpdate()->findOrFail($o->id);
            if (! in_array($o->status, ['pending_confirmation', 'awaiting_arrival', 'no_show'], true)) {
                $this->fail('Jadwal hanya dapat diubah sebelum cucian diterima.');
            }
            $o->load('items.variant.service', 'items.variant.speed');
            foreach ($o->items as $it) {
                $r = $it->variant ? $this->schedule->check($it->variant, $arrival, false, true) : ['available' => false, 'reason' => 'Paket tidak tersedia.'];
                if (! $r['available']) {
                    $this->fail($it->service_name.' ('.$it->speed_name.'): '.$r['reason'], 'arrival');
                }
            }
            $from = $o->status;
            $o->update(['arrival_at' => $arrival, 'reminder_sent_at' => null]);
            $this->history($o, $o->status, 'Jadwal kedatangan diubah ke '.$arrival->format('d M Y H:i'), $by, null, $from);
            if ($o->status === 'no_show') {
                $this->setStatus($o, 'awaiting_arrival', 'Jadwal baru ditetapkan', $by);
                $o->update(['no_show_at' => null]);
            }

            return $o;
        });
    }

    /** Tautkan order tamu ke akun customer setelah kepemilikan terverifikasi (nomor order + kode pengambilan). */
    public function claim(User $user, string $orderNo, string $code): Order
    {
        $customer = $user->customer ?? throw ValidationException::withMessages(['order_no' => 'Profil pelanggan tidak ditemukan.']);
        $o = Order::where('order_no', strtoupper(trim($orderNo)))->first();
        if (! $o || ! hash_equals($o->pickup_code, strtoupper(trim($code)))) {
            throw ValidationException::withMessages(['order_no' => 'Nomor pesanan atau kode pengambilan tidak cocok.']);
        }
        if ($o->customer_id === $customer->id) {
            return $o;
        }
        if ($o->customer?->user_id) {
            throw ValidationException::withMessages(['order_no' => 'Pesanan ini sudah tertaut ke akun lain.']);
        }
        $o->update(['customer_id' => $customer->id]);
        ActivityLog::record('order.claimed', $o, 'Pesanan ditautkan ke akun '.$user->email);

        return $o;
    }
}
