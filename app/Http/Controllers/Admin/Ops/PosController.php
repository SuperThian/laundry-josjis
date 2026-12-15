<?php

namespace App\Http\Controllers\Admin\Ops;

use App\Models\Customer;
use App\Models\Order;
use App\Models\ServiceCategory;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ScheduleService;
use App\Services\ShiftService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PosController extends OpsController
{
    public function __construct(private OrderService $orders, private PaymentService $payments, private ScheduleService $schedule, private ShiftService $shifts) {}

    public function index()
    {
        $now = now();
        $catalog = ServiceCategory::active()->orderBy('sort_order')->with(['services' => fn ($q) => $q->where('is_active', true), 'services.variants.speed', 'services.addons'])->get()
            ->map(fn ($c) => [
                'id' => $c->id, 'name' => $c->name,
                'services' => $c->services->map(fn ($s) => [
                    'id' => $s->id, 'name' => $s->name, 'unit' => $s->price_unit, 'min' => $s->min_qty !== null && $s->price_unit === 'kg' ? (float) $s->min_qty : 0,
                    'step' => (float) ($s->rounding_step ?? 0), 'desc' => $s->work_type ?: $s->description,
                    'variants' => $s->variants->filter(fn ($v) => $v->is_active && $v->speed->is_active)->sortBy(fn ($v) => $v->speed->sort_order)->map(function ($v) use ($now) {
                        $r = $this->schedule->check($v, $now, allowPast: true);

                        return ['id' => $v->id, 'speed' => $v->speed->name, 'price' => (int) $v->price, 'available' => $r['available'], 'reason' => $r['reason'], 'isDefault' => (bool) $v->is_default];
                    })->values(),
                    'addons' => $s->addons->where('is_active', true)->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'unit' => $a->unit, 'price' => (int) $a->price, 'group' => $a->group])->values(),
                ])->filter(fn ($s) => $s['variants']->isNotEmpty())->values(),
            ])->filter(fn ($c) => $c['services']->isNotEmpty())->values();

        return view('admin.pos.index', [
            'catalog' => $catalog,
            'shift' => $this->shifts->current(auth()->user()),
            'idem' => (string) Str::uuid(),
            'midtrans' => $this->payments->midtransConfigured(),
            'canPay' => auth()->user()->can('payments.record'),
        ]);
    }

    public function lookup(Request $r)
    {
        $raw = trim((string) $r->query('q'));
        if ($raw === '') {
            return response()->json(['found' => false, 'message' => 'Ketik atau scan nomor pesanan, kode pengambilan, atau token.']);
        }
        // QR pada nota berisi URL pelacakan; ambil segmen terakhir sebagai token.
        $token = str_contains($raw, '/') ? basename(parse_url($raw, PHP_URL_PATH) ?: $raw) : $raw;
        $up = strtoupper($raw);
        $order = Order::where('order_no', $up)->orWhere('pickup_code', $up)->orWhere('tracking_token', $token)->first();
        if (! $order) {
            return response()->json(['found' => false, 'message' => 'Pesanan tidak ditemukan. Periksa kembali nomor atau kode.']);
        }
        if (! $r->user()->can('orders.view')) {
            return response()->json(['found' => false, 'message' => 'Anda tidak memiliki izin melihat pesanan.']);
        }

        return response()->json([
            'found' => true, 'url' => route('admin.orders.show', $order), 'order_no' => $order->order_no,
            'customer' => $order->customer_name, 'status' => $order->status_label,
        ]);
    }

    public function customers(Request $r)
    {
        $q = trim((string) $r->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }
        $like = $this->like($q);

        return response()->json(Customer::where('is_generic', false)->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like))
            ->orderBy('name')->limit(8)->get(['id', 'name', 'phone', 'email']));
    }

    public function store(Request $r)
    {
        $r->merge(['items' => collect($r->input('items', []))->map(fn ($i) => is_array($i) && isset($i['qty']) ? ['qty' => str_replace(',', '.', (string) $i['qty'])] + $i : $i)->all()]);
        $d = $r->validate([
            'source' => ['required', 'in:walk_in,whatsapp'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'integer', 'exists:service_variants,id'],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'items.*.addons' => ['nullable', 'array'],
            'items.*.addons.*' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'payment_term' => ['required', 'in:now,on_pickup'],
            'pay_method' => ['nullable', 'in:cash,transfer,midtrans'],
            'tendered' => ['nullable', 'integer', 'min:0'],
            'reference' => ['nullable', 'string', 'max:120'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ], [
            'items.required' => 'Pilih minimal satu layanan.', 'items.min' => 'Pilih minimal satu layanan.',
            'items.*.qty.gt' => 'Berat/jumlah harus lebih dari 0.', 'items.*.qty.numeric' => 'Berat/jumlah harus berupa angka.',
            'email.email' => 'Format email tidak valid.',
        ]);
        $user = $r->user();
        $now = $d['payment_term'] === 'now';
        $method = $now ? ($d['pay_method'] ?? null) : null;
        if ($now && ! $method) {
            throw ValidationException::withMessages(['pay_method' => 'Pilih metode pembayaran atau pilih bayar saat pengambilan.']);
        }
        if ($method && $method !== 'midtrans' && ! $user->can('payments.record')) {
            abort(403, 'Anda tidak memiliki izin mencatat pembayaran.');
        }
        if ($method === 'cash' && ! $this->shifts->current($user)) {
            throw ValidationException::withMessages(['pay_method' => 'Buka shift kasir terlebih dahulu untuk menerima pembayaran tunai.']);
        }
        if ($method === 'transfer' && empty($d['reference'])) {
            throw ValidationException::withMessages(['reference' => 'Isi referensi/bukti transfer.']);
        }

        if ($dup = Order::where('idempotency_key', $d['idempotency_key'])->first()) {
            return redirect()->route('admin.orders.show', $dup)->with('warning', 'Transaksi ini sudah tersimpan sebelumnya. Tidak dibuat ganda.');
        }

        $lines = [];
        $actuals = [];
        foreach ($d['items'] as $it) {
            $vid = (int) $it['variant_id'];
            $qty = str_replace(',', '.', (string) $it['qty']);
            $lines[] = ['variant_id' => $vid, 'qty' => $qty, 'addons' => $it['addons'] ?? []];
            $actuals[$vid] = isset($actuals[$vid]) ? bcadd($actuals[$vid], $qty, 2) : $qty;
        }

        $order = $this->orders->create([
            'customer_id' => $d['customer_id'] ?? null, 'name' => $d['name'] ?? null, 'phone' => $d['phone'] ?? null,
            'email' => $d['email'] ?? null, 'notes' => $d['notes'] ?? null, 'items' => $lines, 'actuals' => $actuals,
            'payment_term' => $d['payment_term'], 'idempotency_key' => $d['idempotency_key'],
        ], $d['source'], $user);

        if ($method === 'midtrans') {
            return redirect()->route('admin.orders.show', $order)->with('success', 'Transaksi tersimpan. Bagikan tautan pembayaran online di bawah ke pelanggan.');
        }
        if ($method) {
            try {
                $this->payments->recordManual($order, $method, (int) $order->total, $user, $d['reference'] ?? null, isset($d['tendered']) ? (int) $d['tendered'] : null);
            } catch (ValidationException $e) {
                throw $e->redirectTo(route('admin.orders.show', $order));
            }
        }

        return redirect()->route('admin.orders.nota', ['order' => $order, 'print' => 1])->with('success', 'Transaksi '.$order->order_no.' tersimpan.');
    }
}
