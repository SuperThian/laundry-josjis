<?php

namespace App\Http\Controllers\Admin\Ops;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ServiceVariant;
use App\Services\OrderService;
use App\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BookingController extends OpsController
{
    private const STATUSES = ['pending_confirmation', 'awaiting_arrival', 'no_show'];

    public function __construct(private OrderService $orders, private ScheduleService $schedule) {}

    public function index(Request $r)
    {
        $status = in_array($r->query('status'), self::STATUSES, true) ? $r->query('status') : null;
        [$from, $to] = $this->range($r);

        $q = Order::query()->whereIn('source', ['website', 'whatsapp'])
            ->whereIn('status', $status ? [$status] : self::STATUSES)
            ->when($r->boolean('today'), fn ($q) => $q->whereDate('arrival_at', today()))
            ->when($from, fn ($q) => $q->where('arrival_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('arrival_at', '<', $to->copy()->addDay()))
            ->when(trim((string) $r->query('q')) !== '', function ($q) use ($r) {
                $like = $this->like($r->query('q'));
                $q->where(fn ($w) => $w->where('order_no', 'like', $like)->orWhere('customer_name', 'like', $like)->orWhere('customer_phone', 'like', $like));
            });
        [$col, $dir] = $this->sort($r, ['arrival_at', 'order_no', 'customer_name', 'estimated_total', 'created_at'], 'arrival_at', 'asc');
        $bookings = $q->with('items')->orderBy($col, $dir)->orderBy('id')->paginate(20)->withQueryString();

        $counts = Order::whereIn('source', ['website', 'whatsapp'])->whereIn('status', self::STATUSES)
            ->selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status');

        return view('admin.bookings.index', [
            'bookings' => $bookings, 'counts' => $counts, 'tolerance' => $this->schedule->toleranceMinutes(),
            'filters' => $r->only('q', 'status', 'today', 'from', 'to'), 'sort' => [$col, $dir],
        ]);
    }

    public function show(Order $order)
    {
        abort_unless($order->arrival_at !== null || $order->isPreArrival() || $order->status === 'no_show', 404);
        $order->load('items.variant.speed', 'items.addons', 'histories.user');
        $at = $order->arrival_at && $order->arrival_at->isFuture() ? $order->arrival_at : now();
        $options = [];
        foreach ($order->items as $it) {
            if (! $it->service_id) {
                continue;
            }
            $options[$it->id] = ServiceVariant::with('speed', 'service')->where('service_id', $it->service_id)->get()
                ->map(fn ($v) => ['variant' => $v, 'check' => $this->schedule->check($v, $at, true)])->all();
        }

        return view('admin.bookings.show', [
            'order' => $order, 'options' => $options, 'tolerance' => $this->schedule->toleranceMinutes(),
            'editable' => in_array($order->status, self::STATUSES, true),
        ]);
    }

    public function slots(Request $r)
    {
        $d = $r->validate(['date' => ['required', 'date_format:Y-m-d']]);
        $date = Carbon::createFromFormat('Y-m-d', $d['date'])->startOfDay();

        return response()->json(['slots' => $this->schedule->slots($date, true), 'closed' => $this->schedule->hoursFor($date) === null]);
    }

    public function confirm(Order $order)
    {
        $this->allow('bookings.manage');
        $this->orders->confirm($order, auth()->user());

        return back()->with('success', "Booking {$order->order_no} dikonfirmasi.");
    }

    public function receive(Order $order)
    {
        $this->allow('bookings.manage');
        try {
            $this->orders->receive($order, auth()->user());
        } catch (ValidationException $e) {
            throw $e->redirectTo(route('admin.bookings.show', $order));
        }

        return redirect()->route('admin.orders.show', $order)->with('success', 'Cucian diterima. Lanjutkan dengan menimbang.');
    }

    public function reschedule(Request $r, Order $order)
    {
        $this->allow('bookings.manage');
        $d = $r->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'slot' => ['required', 'regex:/^\d{2}:\d{2}$/'],
        ], ['date.required' => 'Pilih tanggal kedatangan.', 'slot.required' => 'Pilih jam kedatangan.']);
        $arrival = Carbon::createFromFormat('Y-m-d H:i', $d['date'].' '.$d['slot']);
        $this->orders->reschedule($order, $arrival, auth()->user());

        return redirect()->route('admin.bookings.show', $order)->with('success', 'Jadwal kedatangan diubah ke '.wib($arrival).'.');
    }

    public function noShow(Order $order)
    {
        $this->allow('bookings.manage');
        $ok = $this->orders->markNoShow($order, auth()->user());

        return back()->with($ok ? 'success' : 'error', $ok ? "Booking {$order->order_no} ditandai No Show." : 'Booking sudah tidak berstatus menunggu.');
    }

    public function cancel(Request $r, Order $order)
    {
        $this->allow('bookings.manage');
        $d = $r->validate(['reason' => ['required', 'string', 'max:200']], ['reason.required' => 'Alasan pembatalan wajib diisi.']);
        $refund = $this->orders->cancel($order, $d['reason'], 'admin', auth()->user());

        return redirect()->route('admin.bookings.index')->with($refund ? 'warning' : 'success', $refund ? 'Booking dibatalkan. Pesanan sudah ada pembayaran, ajukan refund.' : "Booking {$order->order_no} dibatalkan.");
    }

    public function variant(Request $r, Order $order, OrderItem $item)
    {
        $this->allow('bookings.manage');
        $d = $r->validate(['variant_id' => ['required', 'integer', 'exists:service_variants,id']], ['variant_id.required' => 'Pilih paket pengganti.']);
        $this->orders->changeItemVariant($order, $item, ServiceVariant::findOrFail($d['variant_id']), auth()->user());
        ActivityLog::record('booking.variant_changed', $order, 'Paket diubah pada '.$order->order_no);

        return redirect()->route('admin.bookings.show', $order)->with('success', 'Paket diubah. Silakan coba terima cucian kembali.');
    }
}
