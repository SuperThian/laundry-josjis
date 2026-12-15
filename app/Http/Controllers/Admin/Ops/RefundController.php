<?php

namespace App\Http\Controllers\Admin\Ops;

use App\Models\CashierShift;
use App\Models\Order;
use App\Models\Refund;
use App\Services\RefundService;
use Illuminate\Http\Request;

class RefundController extends OpsController
{
    public function __construct(private RefundService $refunds) {}

    public function index(Request $r)
    {
        $tab = $r->query('tab') === 'refund' ? 'refund' : 'pembatalan';
        $term = trim((string) $r->query('q'));
        $like = $this->like($term);
        $data = ['tab' => $tab, 'term' => $term, 'status' => $r->query('status'), 'onlyNeeds' => $r->boolean('perlu')];

        if ($tab === 'pembatalan') {
            $q = Order::whereIn('status', ['cancelled', 'no_show'])
                ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('order_no', 'like', $like)->orWhere('customer_name', 'like', $like)))
                ->when($r->boolean('perlu'), fn ($q) => $q->where('paid_total', '>', 0)->whereRaw('paid_total > refunded_total'))
                ->orderByDesc('cancelled_at')->orderByDesc('no_show_at')->orderByDesc('id');
            $data['orders'] = $q->paginate(20)->withQueryString();
            $data['refundable'] = $data['orders']->getCollection()->mapWithKeys(fn ($o) => [$o->id => $this->refunds->refundable($o)]);
        } else {
            $data['refunds'] = Refund::with('order', 'requester')
                ->when(array_key_exists($r->query('status'), Refund::STATUS_LABELS), fn ($q) => $q->where('status', $r->query('status')))
                ->when($term !== '', fn ($q) => $q->whereHas('order', fn ($o) => $o->where('order_no', 'like', $like)->orWhere('customer_name', 'like', $like)))
                ->orderByDesc('id')->paginate(20)->withQueryString();
        }
        $data['pending'] = Refund::whereIn('status', ['requested', 'approved'])->count();

        return view('admin.refunds.index', $data);
    }

    public function show(Refund $refund)
    {
        $refund->load('order.payments', 'requester', 'decider');

        return view('admin.refunds.show', [
            'refund' => $refund, 'order' => $refund->order,
            'shift' => CashierShift::where('user_id', auth()->id())->where('status', 'open')->first(),
            'completedBy' => $refund->completed_by ? \App\Models\User::find($refund->completed_by) : null,
        ]);
    }

    public function store(Request $r)
    {
        $this->allow('refunds.request');
        $d = $r->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'amount' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:500'],
        ], ['reason.required' => 'Alasan refund wajib diisi.', 'amount.required' => 'Nominal refund wajib diisi.', 'amount.integer' => 'Nominal harus berupa angka bulat.']);
        $refund = $this->refunds->request(Order::findOrFail($d['order_id']), (int) $d['amount'], $d['reason'], auth()->user());

        return redirect()->route('admin.refunds.show', $refund)->with('success', 'Pengajuan refund dikirim. Menunggu persetujuan Super Admin.');
    }

    public function decide(Request $r, Refund $refund)
    {
        $this->allow('refunds.approve');
        $d = $r->validate(['decision' => ['required', 'in:approve,reject'], 'note' => ['nullable', 'string', 'max:500', 'required_if:decision,reject']], ['note.required_if' => 'Isi alasan penolakan.']);
        $this->refunds->decide($refund, $d['decision'] === 'approve', $d['note'] ?? null, auth()->user());

        return back()->with('success', $d['decision'] === 'approve' ? 'Refund disetujui. Lanjutkan dengan menyelesaikan pengembalian dana.' : 'Refund ditolak.');
    }

    public function complete(Request $r, Refund $refund)
    {
        $this->allow('refunds.approve');
        $d = $r->validate(['method' => ['required', 'in:cash,transfer,midtrans_sandbox'], 'reference' => ['nullable', 'string', 'max:200']], ['method.required' => 'Pilih metode pengembalian.']);
        $this->refunds->complete($refund, $d['method'], $d['reference'] ?? null, auth()->user());

        return back()->with('success', 'Refund diselesaikan.');
    }
}
