<dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
    <dt class="text-muted">Saldo awal</dt><dd class="text-right">{{ rupiah($shift->opening_cash) }}</dd>
    <dt class="text-muted">Penjualan tunai</dt><dd class="text-right">{{ rupiah($summary['cash_sales']) }}</dd>
    <dt class="text-muted">Kas masuk</dt><dd class="text-right">{{ rupiah($summary['cash_in']) }}</dd>
    <dt class="text-muted">Kas keluar</dt><dd class="text-right">-{{ rupiah($summary['cash_out']) }}</dd>
    <dt class="text-muted">Refund tunai</dt><dd class="text-right">-{{ rupiah($summary['cash_refund']) }}</dd>
    <dt class="border-t border-line pt-2 font-bold">{{ $shift->isOpen() ? 'Kas seharusnya (saat ini)' : 'Kas seharusnya' }}</dt><dd class="border-t border-line pt-2 text-right text-base font-extrabold">{{ rupiah($summary['expected_cash']) }}</dd>
    @unless ($shift->isOpen())
        <dt class="text-muted">Kas dihitung</dt><dd class="text-right">{{ rupiah($shift->closing_cash) }}</dd>
        <dt class="font-semibold">Selisih</dt><dd class="text-right font-bold {{ $shift->difference == 0 ? 'text-emerald-700' : 'text-red-600' }}">{{ $shift->difference > 0 ? '+' : '' }}{{ rupiah($shift->difference) }}</dd>
    @endunless
</dl>
<div class="mt-3 rounded-xl bg-slate-50 p-3 text-xs"><p class="font-semibold">Non-tunai (tidak masuk kas laci)</p><p class="text-muted">Transfer manual: {{ rupiah($summary['transfer']) }} ({{ $summary['transfer_count'] }} transaksi). Midtrans Sandbox tidak pernah dihitung sebagai uang tunai.</p></div>
