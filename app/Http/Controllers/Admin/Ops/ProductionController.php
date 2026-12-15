<?php

namespace App\Http\Controllers\Admin\Ops;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use App\Models\ServiceStep;
use App\Models\Setting;
use App\Services\OrderService;
use Illuminate\Http\Request;

class ProductionController extends OpsController
{
    private const PRODUCTION = ['in_production', 'quality_control', 'packing'];

    public function __construct(private OrderService $orders) {}

    public function index(Request $r)
    {
        $near = Setting::int('near_deadline_minutes', 120);
        $term = trim((string) $r->query('q'));
        $like = $this->like($term);
        $matchOrder = fn ($q) => $q->where(fn ($w) => $w->where('order_no', 'like', $like)->orWhere('customer_name', 'like', $like));

        $queue = Order::where('status', 'invoice_approved')->with('items', 'customer')
            ->when($term !== '', $matchOrder)
            ->when($r->integer('service'), fn ($q, $s) => $q->whereHas('items', fn ($i) => $i->where('service_id', $s)))
            ->orderByRaw('deadline_at IS NULL')->orderBy('deadline_at')->limit(50)->get();

        $items = OrderItem::where('status', 'in_production')->with('order', 'steps')
            ->whereHas('order', fn ($q) => $q->whereIn('status', in_array($r->query('status'), self::PRODUCTION, true) ? [$r->query('status')] : self::PRODUCTION)
                ->when($term !== '', $matchOrder))
            ->when($r->integer('service'), fn ($q, $s) => $q->where('service_id', $s))
            ->when($r->query('step'), fn ($q, $code) => $q->whereHas('steps', fn ($s) => $s->where('status', 'in_progress')->where('code', $code)))
            ->when($r->query('indicator') === 'late', fn ($q) => $q->where('deadline_at', '<', now()))
            ->when($r->query('indicator') === 'near', fn ($q) => $q->whereBetween('deadline_at', [now(), now()->addMinutes($near)]))
            ->when($r->query('indicator') === 'normal', fn ($q) => $q->where(fn ($w) => $w->whereNull('deadline_at')->orWhere('deadline_at', '>', now()->addMinutes($near))))
            ->orderByRaw('deadline_at IS NULL')->orderBy('deadline_at')->orderBy('id')->paginate(25)->withQueryString();

        return view('admin.production.index', [
            'queue' => $queue, 'items' => $items,
            'steps' => ServiceStep::select('code', 'name')->distinct()->orderBy('name')->get()->unique('code'),
            'services' => Service::orderBy('name')->get(['id', 'name']),
            'filters' => $r->only('q', 'step', 'status', 'service', 'indicator'),
        ]);
    }

    public function start(Order $order)
    {
        $this->allow('production.manage');
        $this->orders->startProduction($order, auth()->user());

        return back()->with('success', "Produksi {$order->order_no} dimulai.");
    }

    public function step(OrderItem $item)
    {
        $this->allow('production.manage');
        $name = $item->steps()->where('status', 'in_progress')->value('name');
        $order = $this->orders->completeStep($item, auth()->user());

        return back()->with('success', 'Tahap '.($name ?? '').' selesai'.($order->status === 'ready_for_pickup' ? '. Seluruh cucian '.$order->order_no.' siap diambil.' : '.'));
    }
}
