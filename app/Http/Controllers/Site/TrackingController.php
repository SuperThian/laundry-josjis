<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

class TrackingController extends Controller
{
    private function order(string $token): Order
    {
        return Order::with(['items.addons', 'items.steps'])->where('tracking_token', $token)->firstOrFail();
    }

    public function lookup()
    {
        return view('tracking.lookup');
    }

    public function find(Request $r)
    {
        $d = $r->validate([
            'order_no' => ['nullable', 'string', 'max:40'],
            'pickup_code' => ['nullable', 'string', 'max:20'],
            'token' => ['nullable', 'string', 'max:200'],
        ]);
        $generic = ValidationException::withMessages(['order_no' => 'Pesanan tidak ditemukan. Periksa kembali nomor pesanan dan kode pengambilan, atau gunakan tautan pelacakan dari email/halaman booking.']);

        $order = null;
        if (filled($d['token'] ?? null)) {
            $token = basename(parse_url(trim($d['token']), PHP_URL_PATH) ?: trim($d['token']));
            $order = Order::where('tracking_token', $token)->first();
        } elseif (filled($d['order_no'] ?? null) && filled($d['pickup_code'] ?? null)) {
            $o = Order::where('order_no', strtoupper(trim($d['order_no'])))->first();
            $order = $o && hash_equals($o->pickup_code, strtoupper(trim($d['pickup_code']))) ? $o : null;
        } else {
            throw ValidationException::withMessages(['order_no' => 'Isi nomor pesanan dan kode pengambilan, atau tautan pelacakan.']);
        }
        if (! $order) {
            throw $generic;
        }

        return redirect()->route('tracking.show', $order->tracking_token);
    }

    public function show(Request $r, string $token)
    {
        $order = $this->order($token);
        $u = $r->user();
        if ($u && $u->is_active && $u->isStaff() && $u->can('orders.view') && Route::has('admin.orders.show')) {
            return redirect()->route('admin.orders.show', $order);
        }

        $timeline = $order->histories()->whereNull('order_item_id')->reorder('id')->get();
        $payments = app(PaymentService::class);
        $hasInvoice = $order->hasInvoice();
        $payable = $hasInvoice && in_array($order->status, PaymentService::PAYABLE, true) && $order->status !== 'weighing' && $order->balance > 0;

        return view('tracking.show', [
            'order' => $order, 'timeline' => $timeline, 'hasInvoice' => $hasInvoice,
            'payable' => $payable, 'midtrans' => $payments->midtransConfigured(),
            'awaitingApproval' => $order->status === 'weighing' && $hasInvoice,
            'canCancel' => $order->isPreArrival(),
            'canRequestCancel' => ! $order->isPreArrival() && ! $order->isTerminal(),
            'trackUrl' => route('tracking.show', $order->tracking_token),
            'name' => Mask::name($order->customer_name), 'phone' => Mask::phone($order->customer_phone),
        ]);
    }

    public function cancel(Request $r, string $token, OrderService $orders)
    {
        $order = $this->order($token);
        $d = $r->validate(['reason' => ['required', 'string', 'max:255']], ['reason.required' => 'Tuliskan alasan pembatalan.']);
        $orders->cancel($order, $d['reason'], 'customer');

        return redirect()->route('tracking.show', $token)->with('success', 'Pesanan dibatalkan.');
    }

    public function approve(string $token, OrderService $orders)
    {
        $order = $this->order($token);
        $orders->approveInvoice($order, 'customer_online');

        return redirect()->route('tracking.show', $token)->with('success', 'Invoice disetujui. Cucian Anda akan segera diproses.');
    }

    public function pay(string $token, PaymentService $payments)
    {
        $order = $this->order($token);
        $payment = $payments->createSnap($order);

        return response()->json(['token' => $payment->snap_token, 'client_key' => config('services.midtrans.client_key')]);
    }

    public function invoice(string $token)
    {
        $order = $this->order($token);
        $invoice = $order->invoice;

        return view('invoice.show', [
            'order' => $order, 'invoice' => $invoice, 'final' => $invoice !== null,
            'phone' => Mask::phone($order->customer_phone),
        ]);
    }
}
