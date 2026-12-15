<?php

namespace App\Http\Controllers\Admin\Core;

use App\Http\Controllers\Controller;
use App\Models\CashierShift;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Setting;
use App\Services\ShiftService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request, ShiftService $shifts)
    {
        $user = $request->user();
        $today = now()->startOfDay();
        $producing = ['in_production', 'quality_control', 'packing'];
        $near = now()->addMinutes(Setting::int('near_deadline_minutes', 120));
        $unfinished = OrderItem::whereIn('status', ['pending', 'in_production'])->whereHas('order', fn ($q) => $q->whereIn('status', $producing));

        $cards = [
            'bookings_today' => Order::whereIn('source', ['website', 'whatsapp'])->whereNotNull('arrival_at')->whereDate('arrival_at', $today)->count(),
            'not_arrived' => Order::whereIn('status', Order::PRE_ARRIVAL)->whereDate('arrival_at', $today)->count(),
            'new_orders' => Order::whereDate('created_at', $today)->count(),
            'in_progress' => Order::whereIn('status', $producing)->count(),
            'ready' => Order::where('status', 'ready_for_pickup')->count(),
            'near_deadline' => (clone $unfinished)->whereBetween('deadline_at', [now(), $near])->count(),
            'late' => (clone $unfinished)->where('deadline_at', '<', now())->count(),
        ];

        $canFinance = $user->can('reports.view') || $user->can('payments.view');
        $finance = null;
        $trend = ['labels' => [], 'values' => []];
        if ($canFinance) {
            $net = fn ($from, $to) => (int) Payment::where('status', 'paid')->where('is_sandbox', false)->whereBetween('paid_at', [$from, $to])->sum('amount')
                - (int) Refund::where('status', 'completed')->where('is_sandbox', false)->whereBetween('completed_at', [$from, $to])->sum('amount');
            $finance = [
                'today' => $net($today, now()->endOfDay()),
                'month' => $net(now()->startOfMonth(), now()->endOfDay()),
                'unpaid' => (int) Order::whereIn('status', ['weighing', 'invoice_approved', 'in_production', 'quality_control', 'packing', 'ready_for_pickup'])
                    ->whereColumn('paid_total', '<', 'total')->selectRaw('COALESCE(SUM(total - paid_total + refunded_total),0) as s')->value('s'),
                'unpaid_count' => Order::whereIn('status', ['weighing', 'invoice_approved', 'in_production', 'quality_control', 'packing', 'ready_for_pickup'])->whereColumn('paid_total', '<', 'total')->count(),
                'sandbox' => (int) Payment::where('status', 'paid')->where('is_sandbox', true)->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfDay()])->sum('amount'),
            ];
            $rows = Payment::where('status', 'paid')->where('is_sandbox', false)->where('paid_at', '>=', now()->subDays(13)->startOfDay())
                ->selectRaw('DATE(paid_at) d, SUM(amount) s')->groupBy('d')->pluck('s', 'd');
            for ($i = 13; $i >= 0; $i--) {
                $d = now()->subDays($i);
                $trend['labels'][] = $d->translatedFormat('d M');
                $trend['values'][] = (int) ($rows[$d->toDateString()] ?? 0);
            }
        }

        $services = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('orders.status', ['cancelled', 'no_show'])
            ->where('orders.created_at', '>=', now()->subDays(30))
            ->groupBy('order_items.service_name')
            ->orderByDesc(DB::raw('COUNT(*)'))->limit(6)
            ->get(['order_items.service_name', DB::raw('COUNT(*) as n')]);

        $myShift = $shifts->current($user);
        $openShifts = CashierShift::with('user')->where('status', 'open')->get()->map(fn ($s) => ['shift' => $s, 'sum' => $shifts->summary($s)]);

        $urgent = OrderItem::with('order')
            ->whereIn('status', ['pending', 'in_production'])->whereHas('order', fn ($q) => $q->whereIn('status', $producing))
            ->whereNotNull('deadline_at')->orderBy('deadline_at')->limit(6)->get();

        return view('admin.dashboard.index', compact('cards', 'finance', 'trend', 'services', 'myShift', 'openShifts', 'urgent', 'canFinance'));
    }
}
