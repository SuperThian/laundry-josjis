<?php

namespace App\Http\Controllers\Admin\Ops;

use App\Models\CashierShift;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class PickupController extends OpsController
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $r)
    {
        $term = trim((string) $r->query('q'));
        $token = str_contains($term, '/') ? basename(parse_url($term, PHP_URL_PATH) ?: $term) : $term;
        $like = $this->like($term);
        $orders = Order::where('status', 'ready_for_pickup')->with('items')
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('order_no', 'like', $like)->orWhere('customer_name', 'like', $like)
                ->orWhere('customer_phone', 'like', $like)->orWhere('pickup_code', strtoupper($term))->orWhere('tracking_token', $token)))
            ->orderBy('ready_at')->paginate(15)->withQueryString();

        return view('admin.pickup.index', [
            'orders' => $orders, 'term' => $term,
            'shift' => CashierShift::where('user_id', auth()->id())->where('status', 'open')->first(),
        ]);
    }

    public function handOver(Request $r, Order $order)
    {
        $this->allow('pickup.manage');
        $d = $r->validate([
            'pickup_code' => ['nullable', 'string', 'max:20'],
            'identity_verified' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:300'],
            'receiver_name' => ['nullable', 'string', 'max:120'],
        ]);
        $this->orders->handOver($order, $d, auth()->user());

        return redirect()->route('admin.pickup.index')->with('success', "Cucian {$order->order_no} diserahkan kepada ".($d['receiver_name'] ?: $order->customer_name).'.');
    }
}
