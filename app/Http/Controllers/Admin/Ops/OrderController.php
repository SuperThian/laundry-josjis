<?php

namespace App\Http\Controllers\Admin\Ops;

use App\Models\ActivityLog;
use App\Models\CashierShift;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ServiceVariant;
use App\Models\Setting;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\RefundService;
use App\Services\ScheduleService;
use Illuminate\Http\Request;

class OrderController extends OpsController
{
    public function __construct(private OrderService $orders, private PaymentService $payments, private RefundService $refunds, private ScheduleService $schedule) {}

    public function index(Request $r)
    {
        [$from, $to] = $this->range($r);
        $near = Setting::int('near_deadline_minutes', 120);
        $open = array_merge(Order::TERMINAL, ['ready_for_pickup']);

        $q = Order::query()
            ->when(trim((string) $r->query('q')) !== '', function ($q) use ($r) {
                $like = $this->like($r->query('q'));
                $q->where(fn ($w) => $w->where('order_no', 'like', $like)->orWhere('customer_name', 'like', $like)
                    ->orWhere('customer_phone', 'like', $like)->orWhere('pickup_code', 'like', $like));
            })
            ->when(array_key_exists($r->query('status'), Order::STATUS_LABELS), fn ($q) => $q->where('status', $r->query('status')))
            ->when(array_key_exists($r->query('payment_status'), Order::PAYMENT_LABELS), fn ($q) => $q->where('payment_status', $r->query('payment_status')))
            ->when(array_key_exists($r->query('source'), Order::SOURCE_LABELS), fn ($q) => $q->where('source', $r->query('source')))
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<', $to->copy()->addDay()))
            ->when($r->query('deadline') === 'late', fn ($q) => $q->whereNotIn('status', $open)->whereNotNull('deadline_at')->where('deadline_at', '<', now()))
            ->when($r->query('deadline') === 'near', fn ($q) => $q->whereNotIn('status', $open)->whereBetween('deadline_at', [now(), now()->addMinutes($near)]))
            ->when($r->query('deadline') === 'normal', fn ($q) => $q->whereNotIn('status', $open)->whereNotNull('deadline_at')->where('deadline_at', '>', now()->addMinutes($near)));

        [$col, $dir] = $this->sort($r, ['order_no', 'created_at', 'customer_name', 'total', 'deadline_at', 'status', 'payment_status'], 'created_at');
        $orders = $q->orderBy($col, $dir)->orderByDesc('id')->paginate(20)->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders, 'sort' => [$col, $dir],
            'filters' => $r->only('q', 'status', 'payment_status', 'source', 'from', 'to', 'deadline'),
        ]);
    }

    public function show(Order $order)
    {
        $order->load('items.addons', 'items.steps.doneBy', 'items.service.addons', 'items.variant.speed', 'histories.user', 'invoices', 'payments.receiver', 'refunds.requester', 'complaints', 'customer');
        $user = auth()->user();
        $at = $order->isPreArrival() && $order->arrival_at ? $order->arrival_at : now();
        $options = [];
        foreach ($order->items as $it) {
            if ($it->service_id && in_array($order->status, ['received', 'weighing', 'invoice_approved'], true)) {
                $options[$it->id] = ServiceVariant::with('speed', 'service')->where('service_id', $it->service_id)->get()
                    ->map(fn ($v) => ['variant' => $v, 'check' => $this->schedule->check($v, $at, true)])->all();
            }
        }

        return view('admin.orders.show', [
            'order' => $order, 'options' => $options,
            'shift' => CashierShift::where('user_id', $user->id)->where('status', 'open')->first(),
            'refundable' => $this->refunds->refundable($order),
            'trackingUrl' => $this->trackingUrl($order),
            'midtrans' => $this->payments->midtransConfigured(),
            'payable' => in_array($order->status, PaymentService::PAYABLE, true) && $order->balance > 0 && $order->hasInvoice(),
        ]);
    }

    public function weigh(Request $r, Order $order)
    {
        $this->allow('orders.manage');
        $r->merge(['actuals' => collect($r->input('actuals', []))->map(fn ($v) => is_string($v) ? str_replace(',', '.', $v) : $v)->all()]);
        $d = $r->validate([
            'actuals' => ['required', 'array'],
            'actuals.*' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['nullable', 'array'],
            'addons.*.*' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ], ['actuals.*.required' => 'Berat/jumlah aktual wajib diisi.', 'actuals.*.numeric' => 'Berat/jumlah aktual harus berupa angka.', 'actuals.*.gt' => 'Berat/jumlah aktual harus lebih dari 0.']);

        $ids = $order->items()->pluck('id')->all();
        $actuals = [];
        $sel = [];
        foreach ($ids as $id) {
            $actuals[$id] = str_replace(',', '.', (string) ($d['actuals'][$id] ?? ''));
            $sel[$id] = collect($d['addons'][$id] ?? [])->filter(fn ($q) => (int) $q > 0)->map(fn ($q) => (int) $q)->all();
        }
        $order = $this->orders->recordWeights($order, $actuals, auth()->user(), $sel);
        if ($r->input('after') === 'approve') {
            $this->orders->approveInvoice($order, 'counter', auth()->user());

            return back()->with('success', 'Penimbangan disimpan dan invoice disetujui di kasir.');
        }

        return back()->with('success', 'Penimbangan disimpan. Invoice final diterbitkan.');
    }

    public function approve(Order $order)
    {
        $this->allow('orders.manage');
        $this->orders->approveInvoice($order, 'counter', auth()->user());

        return back()->with('success', 'Invoice disetujui di kasir.');
    }

    public function variant(Request $r, Order $order, OrderItem $item)
    {
        $this->allow('orders.manage');
        $d = $r->validate(['variant_id' => ['required', 'integer', 'exists:service_variants,id']], ['variant_id.required' => 'Pilih paket pengganti.']);
        $this->orders->changeItemVariant($order, $item, ServiceVariant::findOrFail($d['variant_id']), auth()->user());

        return back()->with('success', 'Paket diubah. Timbang ulang bila invoice sebelumnya sudah terbit.');
    }

    public function term(Request $r, Order $order)
    {
        $this->allow('orders.manage');
        $d = $r->validate(['payment_term' => ['required', 'in:now,on_pickup']]);
        abort_if($order->isTerminal(), 422, 'Pesanan sudah selesai.');
        $order->update(['payment_term' => $d['payment_term']]);
        ActivityLog::record('order.payment_term', $order, $order->order_no.': '.($d['payment_term'] === 'on_pickup' ? 'bayar saat pengambilan' : 'bayar sekarang'));

        return back()->with('success', 'Termin pembayaran diperbarui.');
    }

    public function pay(Request $r, Order $order)
    {
        $this->allow('payments.record');
        $d = $r->validate([
            'method' => ['required', 'in:cash,transfer'],
            'amount' => ['required', 'integer', 'min:1'],
            'tendered' => ['nullable', 'integer', 'min:0'],
            'reference' => ['nullable', 'string', 'max:120'],
        ], ['method.required' => 'Pilih metode pembayaran.', 'amount.required' => 'Nominal pembayaran wajib diisi.', 'amount.integer' => 'Nominal harus berupa angka bulat.']);
        $p = $this->payments->recordManual($order, $d['method'], (int) $d['amount'], auth()->user(), $d['reference'] ?? null, isset($d['tendered']) && $d['tendered'] !== null ? (int) $d['tendered'] : null);
        $change = $p->method === 'cash' && $p->tendered > $p->amount ? ' Kembalian '.rupiah($p->tendered - $p->amount).'.' : '';

        return back()->with('success', 'Pembayaran '.rupiah($p->amount).' dicatat.'.$change);
    }

    public function cancel(Request $r, Order $order)
    {
        $this->allow('orders.manage');
        $d = $r->validate(['reason' => ['required', 'string', 'max:200']], ['reason.required' => 'Alasan pembatalan wajib diisi.']);
        $needs = $this->orders->cancel($order, $d['reason'], 'admin', auth()->user());

        return back()->with($needs ? 'warning' : 'success', $needs ? 'Pesanan dibatalkan. Pesanan ini sudah dibayar: ajukan refund pada bagian Refund di bawah.' : 'Pesanan dibatalkan.');
    }
}
