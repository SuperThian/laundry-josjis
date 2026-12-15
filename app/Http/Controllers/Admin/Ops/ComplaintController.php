<?php

namespace App\Http\Controllers\Admin\Ops;

use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\RefundService;
use Illuminate\Http\Request;

class ComplaintController extends OpsController
{
    public function __construct(private OrderService $orders, private RefundService $refunds) {}

    public function index(Request $r)
    {
        $term = trim((string) $r->query('q'));
        $like = $this->like($term);
        $q = Complaint::with('order', 'handler')
            ->when(array_key_exists($r->query('status'), Complaint::STATUS_LABELS), fn ($q) => $q->where('status', $r->query('status')))
            ->when(array_key_exists($r->query('type'), Complaint::TYPE_LABELS), fn ($q) => $q->where('type', $r->query('type')))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('ticket_no', 'like', $like)->orWhere('name', 'like', $like)->orWhere('subject', 'like', $like)
                ->orWhereHas('order', fn ($o) => $o->where('order_no', 'like', $like))));
        [$col, $dir] = $this->sort($r, ['created_at', 'ticket_no', 'status', 'name'], 'created_at');

        return view('admin.complaints.index', [
            'complaints' => $q->orderBy($col, $dir)->paginate(20)->withQueryString(), 'sort' => [$col, $dir],
            'filters' => $r->only('q', 'status', 'type'),
            'counts' => Complaint::whereIn('status', ['open', 'in_review'])->count(),
        ]);
    }

    public function show(Complaint $complaint)
    {
        $complaint->load('order.items', 'handler');

        return view('admin.complaints.show', ['c' => $complaint, 'canCancel' => $complaint->type === 'cancellation_request' && $complaint->order
            && in_array($complaint->order->status, Order::CANCELLABLE_BY_ADMIN, true)]);
    }

    public function update(Request $r, Complaint $complaint)
    {
        $this->allow('complaints.manage');
        $d = $r->validate([
            'status' => ['required', 'in:open,in_review,resolved,rejected'],
            'resolution' => ['nullable', 'string', 'max:2000', 'required_if:status,resolved', 'required_if:status,rejected'],
        ], ['resolution.required_if' => 'Isi catatan penyelesaian atau alasan penolakan.']);
        $done = in_array($d['status'], ['resolved', 'rejected'], true);
        $complaint->update([
            'status' => $d['status'], 'resolution' => $d['resolution'] ?? null, 'handled_by' => auth()->id(),
            'resolved_at' => $done ? ($complaint->resolved_at ?? now()) : null,
        ]);
        ActivityLog::record('complaint.updated', $complaint, 'Tiket '.$complaint->ticket_no.' menjadi '.Complaint::STATUS_LABELS[$d['status']]);

        return back()->with('success', 'Tiket diperbarui.');
    }

    public function cancelOrder(Complaint $complaint)
    {
        $this->allow('complaints.manage');
        abort_unless($complaint->type === 'cancellation_request' && $complaint->order, 404);
        $order = $complaint->order;
        $needsRefund = $this->orders->cancel($order, 'Permintaan pembatalan pelanggan ('.$complaint->ticket_no.')', 'admin', auth()->user());
        $complaint->update(['status' => 'resolved', 'handled_by' => auth()->id(), 'resolved_at' => now(), 'resolution' => $complaint->resolution ?: 'Pesanan dibatalkan sesuai permintaan pelanggan.']);

        return redirect()->route('admin.complaints.show', $complaint)->with($needsRefund ? 'warning' : 'success',
            $needsRefund ? 'Pesanan dibatalkan. Pesanan sudah dibayar sebesar '.rupiah($this->refunds->refundable($order)).': ajukan refund dari halaman pesanan.' : 'Pesanan dibatalkan dan tiket diselesaikan.');
    }
}
