<?php

namespace App\Http\Controllers\Admin\Ops;

use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends OpsController
{
    public function index(Request $r)
    {
        [$from, $to] = $this->range($r);
        $term = trim((string) $r->query('q'));
        $base = Payment::query()
            ->when(array_key_exists($r->query('method'), Payment::METHOD_LABELS), fn ($q) => $q->where('method', $r->query('method')))
            ->when(array_key_exists($r->query('status'), Payment::STATUS_LABELS), fn ($q) => $q->where('status', $r->query('status')))
            ->when($r->query('sandbox') === 'yes', fn ($q) => $q->where('is_sandbox', true))
            ->when($r->query('sandbox') === 'no', fn ($q) => $q->where('is_sandbox', false))
            ->when($r->boolean('ganda'), fn ($q) => $q->where(fn ($w) => $w->where('status', 'duplicate')->orWhere('note', 'like', 'Pembayaran ganda%')))
            ->when($from, fn ($q) => $q->whereRaw('COALESCE(paid_at, created_at) >= ?', [$from]))
            ->when($to, fn ($q) => $q->whereRaw('COALESCE(paid_at, created_at) < ?', [$to->copy()->addDay()]))
            ->when($term !== '', fn ($q) => $q->whereHas('order', fn ($o) => $o->where('order_no', 'like', $this->like($term))));

        $t = (clone $base)->reorder()->selectRaw("
            COALESCE(SUM(CASE WHEN status = 'paid' AND is_sandbox = 0 THEN amount END), 0) AS real_total,
            COALESCE(SUM(CASE WHEN status = 'paid' AND is_sandbox = 1 THEN amount END), 0) AS sandbox_total,
            COALESCE(SUM(CASE WHEN status = 'pending' THEN amount END), 0) AS pending_total,
            COUNT(*) AS n")->first();

        [$col, $dir] = $this->sort($r, ['created_at', 'paid_at', 'amount', 'method', 'status'], 'created_at');
        $payments = (clone $base)->with('order', 'receiver')->orderBy($col, $dir)->orderByDesc('id')->paginate(25)->withQueryString();

        return view('admin.payments.index', [
            'payments' => $payments, 'totals' => $t, 'sort' => [$col, $dir],
            'filters' => $r->only('q', 'method', 'status', 'sandbox', 'from', 'to', 'ganda'),
        ]);
    }
}
