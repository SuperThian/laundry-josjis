<?php

namespace App\Http\Controllers\Admin\Ops;

use App\Models\CashierShift;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends OpsController
{
    private const GROUPS = [
        'day' => ['DATE(%s)', 'Harian'],
        'week' => ["DATE_FORMAT(%s, '%%x-W%%v')", 'Mingguan'],
        'month' => ["DATE_FORMAT(%s, '%%Y-%%m')", 'Bulanan'],
    ];

    /** Pesanan yang sudah menjadi transaksi (bukan booking yang belum datang / batal). */
    private const NOT_TRANSACTION = ['pending_confirmation', 'awaiting_arrival', 'cancelled', 'no_show'];

    public function index(Request $r)
    {
        [$from, $to] = $this->range($r, now()->startOfMonth()->toDateString(), now()->toDateString());
        $from ??= now()->startOfMonth();
        $to ??= now()->startOfDay();
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }
        $start = $from->copy()->startOfDay();
        $end = $to->copy()->endOfDay();
        $group = array_key_exists($r->query('group'), self::GROUPS) ? $r->query('group') : 'day';

        $series = $this->revenueSeries($start, $end, $group);
        $real = (int) Payment::where('status', 'paid')->where('is_sandbox', false)->whereBetween('paid_at', [$start, $end])->sum('amount');
        $refunded = (int) Refund::where('status', 'completed')->where('is_sandbox', false)->whereBetween('completed_at', [$start, $end])->sum('amount');
        $sandbox = Payment::where('status', 'paid')->where('is_sandbox', true)->whereBetween('paid_at', [$start, $end])->selectRaw('COUNT(*) n, COALESCE(SUM(amount),0) total')->first();
        $pending = Payment::where('status', 'pending')->whereBetween('created_at', [$start, $end])->selectRaw('COUNT(*) n, COALESCE(SUM(amount),0) total')->first();
        $estimate = Order::whereIn('status', Order::PRE_ARRIVAL)->whereBetween('arrival_at', [$start, $end])->selectRaw('COUNT(*) n, COALESCE(SUM(estimated_total),0) total')->first();
        $cancel = Order::where('status', 'cancelled')->whereBetween('cancelled_at', [$start, $end])->count();
        $noShow = Order::where('status', 'no_show')->whereBetween('no_show_at', [$start, $end])->count();
        $txCount = Order::whereNotIn('status', self::NOT_TRANSACTION)->whereBetween('created_at', [$start, $end])->count();

        $datasets = $this->datasets($start, $end, $series, $group);

        if ($r->query('export') === 'csv') {
            $key = $r->query('report');
            abort_unless(isset($datasets[$key]), 404);

            return $this->csv($key, $datasets[$key], $start, $end);
        }

        return view('admin.reports.index', [
            'from' => $start, 'to' => $end, 'group' => $group, 'groups' => self::GROUPS,
            'figures' => compact('real', 'refunded', 'sandbox', 'pending', 'estimate', 'cancel', 'noShow', 'txCount'),
            'net' => $real - $refunded,
            'chart' => ['labels' => array_keys($series), 'values' => array_values(array_map(fn ($x) => $x['net'], $series))],
            'datasets' => $datasets,
        ]);
    }

    /** @return array<string,array{revenue:int,refund:int,net:int}> */
    private function revenueSeries(Carbon $start, Carbon $end, string $group): array
    {
        $expr = fn (string $col) => sprintf(self::GROUPS[$group][0], $col);
        $pay = Payment::where('status', 'paid')->where('is_sandbox', false)->whereBetween('paid_at', [$start, $end])
            ->selectRaw($expr('paid_at').' AS k, SUM(amount) AS t')->groupBy('k')->pluck('t', 'k');
        $ref = Refund::where('status', 'completed')->where('is_sandbox', false)->whereBetween('completed_at', [$start, $end])
            ->selectRaw($expr('completed_at').' AS k, SUM(amount) AS t')->groupBy('k')->pluck('t', 'k');
        $out = [];
        foreach ($pay->keys()->merge($ref->keys())->unique()->sort() as $k) {
            $a = (int) ($pay[$k] ?? 0);
            $b = (int) ($ref[$k] ?? 0);
            $out[$k] = ['revenue' => $a, 'refund' => $b, 'net' => $a - $b];
        }

        return $out;
    }

    /** Setiap dataset: title, cols [[label,type]], rows (nilai mentah). */
    private function datasets(Carbon $start, Carbon $end, array $series, string $group): array
    {
        $tx = fn () => Order::whereNotIn('status', self::NOT_TRANSACTION)->whereBetween('created_at', [$start, $end]);

        $sources = $tx()->selectRaw('source, COUNT(*) n, COALESCE(SUM(total),0) t')->groupBy('source')->orderByDesc('n')->get()
            ->map(fn ($x) => [Order::SOURCE_LABELS[$x->source] ?? $x->source, (int) $x->n, (int) $x->t])->all();

        $services = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('orders.status', self::NOT_TRANSACTION)->where('order_items.status', '!=', 'cancelled')
            ->whereBetween('orders.created_at', [$start, $end])
            ->selectRaw('order_items.service_name, order_items.speed_name, COUNT(DISTINCT orders.id) n, COALESCE(SUM(order_items.billed_qty),0) q, COALESCE(SUM(order_items.line_total + order_items.addons_total),0) t')
            ->groupBy('order_items.service_name', 'order_items.speed_name')->orderByDesc('t')->get()
            ->map(fn ($x) => [$x->service_name, $x->speed_name, (int) $x->n, round((float) $x->q, 2), (int) $x->t])->all();

        $methods = Payment::where('status', 'paid')->whereBetween('paid_at', [$start, $end])
            ->selectRaw('method, is_sandbox, COUNT(*) n, SUM(amount) t')->groupBy('method', 'is_sandbox')->orderBy('is_sandbox')->get()
            ->map(fn ($x) => [(Payment::METHOD_LABELS[$x->method] ?? $x->method).($x->is_sandbox ? ' (Sandbox, bukan uang sungguhan)' : ''), (int) $x->n, (int) $x->t])->all();

        $unpaid = Order::whereNotIn('status', ['cancelled', 'no_show', 'pending_confirmation', 'awaiting_arrival'])->where('total', '>', 0)
            ->whereRaw('total - paid_total + refunded_total > 0')->orderBy('created_at')->limit(200)->get()
            ->map(fn ($o) => [$o->order_no, $o->customer_name, $o->status_label, $o->payment_term === 'on_pickup' ? 'Saat pengambilan' : 'Sekarang', (int) $o->total, (int) $o->paid_total, (int) $o->balance])->all();

        $refunds = Refund::with('order')->whereBetween('created_at', [$start, $end])->orderByDesc('id')->limit(300)->get()
            ->map(fn ($f) => [$f->order->order_no, Refund::STATUS_LABELS[$f->status] ?? $f->status, $f->method ? (Refund::METHOD_LABELS[$f->method] ?? $f->method) : '-', $f->is_sandbox ? 'Ya' : 'Tidak', (int) $f->amount, $f->created_at->timezone('Asia/Jakarta')->format('Y-m-d H:i')])->all();

        $shifts = CashierShift::with('user')->whereBetween('opened_at', [$start, $end])->orderBy('opened_at')->get()
            ->map(fn ($s) => [$s->opened_at->timezone('Asia/Jakarta')->format('Y-m-d H:i'), $s->user->name, (int) $s->shift_no, (int) $s->opening_cash,
                $s->status === 'closed' ? (int) $s->expected_cash : null, $s->status === 'closed' ? (int) $s->closing_cash : null, $s->status === 'closed' ? (int) $s->difference : null, $s->status === 'closed' ? 'Ditutup' : 'Berjalan'])->all();

        return [
            'revenue' => ['title' => 'Pendapatan '.strtolower(self::GROUPS[$group][1]), 'note' => 'Pembayaran lunas non-Sandbox dikurangi refund selesai non-Sandbox.',
                'cols' => [['Periode', 'text'], ['Pendapatan kotor', 'money'], ['Refund', 'money'], ['Pendapatan bersih', 'money']],
                'rows' => array_map(fn ($k, $v) => [$k, $v['revenue'], $v['refund'], $v['net']], array_keys($series), array_values($series))],
            'sources' => ['title' => 'Transaksi per sumber', 'note' => null, 'cols' => [['Sumber', 'text'], ['Transaksi', 'int'], ['Nilai', 'money']], 'rows' => $sources],
            'services' => ['title' => 'Per layanan', 'note' => 'Item pesanan yang tidak dibatalkan.', 'cols' => [['Layanan', 'text'], ['Paket', 'text'], ['Pesanan', 'int'], ['Kuantitas ditagih', 'text'], ['Nilai', 'money']], 'rows' => $services],
            'methods' => ['title' => 'Per metode pembayaran', 'note' => 'Midtrans Sandbox bukan uang sungguhan.', 'cols' => [['Metode', 'text'], ['Transaksi', 'int'], ['Nominal', 'money']], 'rows' => $methods],
            'unpaid' => ['title' => 'Tagihan belum lunas', 'note' => 'Posisi saat ini (tidak dibatasi rentang tanggal).', 'cols' => [['Pesanan', 'text'], ['Pelanggan', 'text'], ['Status', 'text'], ['Termin', 'text'], ['Total', 'money'], ['Dibayar', 'money'], ['Sisa', 'money']], 'rows' => $unpaid],
            'refunds' => ['title' => 'Refund', 'note' => null, 'cols' => [['Pesanan', 'text'], ['Status', 'text'], ['Metode', 'text'], ['Sandbox', 'text'], ['Nominal', 'money'], ['Diajukan', 'text']], 'rows' => $refunds],
            'shifts' => ['title' => 'Rekap shift kasir', 'note' => null, 'cols' => [['Dibuka', 'text'], ['Kasir', 'text'], ['Shift', 'int'], ['Saldo awal', 'money'], ['Seharusnya', 'money'], ['Dihitung', 'money'], ['Selisih', 'money'], ['Status', 'text']], 'rows' => $shifts],
        ];
    }

    private function csv(string $key, array $set, Carbon $start, Carbon $end)
    {
        $name = 'laporan-'.$key.'-'.$start->format('Ymd').'-'.$end->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($set) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, array_column($set['cols'], 0));
            foreach ($set['rows'] as $row) {
                fputcsv($f, $row);
            }
            fclose($f);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
