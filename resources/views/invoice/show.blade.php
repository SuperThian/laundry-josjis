<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $final ? 'Invoice '.$invoice->invoice_no : 'Estimasi '.$order->order_no }} - Laundry Josjis</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface py-6 print:bg-white print:py-0">
<div class="mx-auto max-w-2xl px-4">
    <div class="no-print mb-4 flex justify-between">
        <a href="{{ route('tracking.show', $order->tracking_token) }}" class="btn-outline btn-sm"><i data-lucide="arrow-left" class="size-4"></i>Kembali</a>
        <button type="button" class="btn-primary btn-sm" onclick="window.print()"><i data-lucide="printer" class="size-4"></i>Cetak</button>
    </div>
    <div class="card card-pad sm:p-8 print:border-0">
        <div class="flex items-start justify-between gap-4 border-b border-line pb-4">
            <div><x-logo />@if (setting('contact_address'))<p class="mt-2 text-xs text-muted">{{ setting('contact_address') }}</p>@endif @if (setting('contact_phone'))<p class="text-xs text-muted">Telp {{ setting('contact_phone') }}</p>@endif</div>
            <div class="text-right"><p class="text-lg font-extrabold">{{ $final ? 'INVOICE' : 'ESTIMASI' }}</p><p class="text-xs text-muted">{{ $final ? $invoice->invoice_no : 'Bukan invoice final' }}</p></div>
        </div>
        <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
            <div><dt class="text-xs text-muted">Pesanan</dt><dd class="font-semibold">{{ $order->order_no }}</dd></div>
            <div><dt class="text-xs text-muted">{{ $final ? 'Diterbitkan' : 'Dibuat' }}</dt><dd>{{ wib($final ? $invoice->issued_at : $order->created_at) }}</dd></div>
            <div><dt class="text-xs text-muted">Pelanggan</dt><dd>{{ $order->customer_name }} ({{ $phone }})</dd></div>
            <div><dt class="text-xs text-muted">Status</dt><dd>{{ $order->status_label }} / {{ $order->payment_label }}</dd></div>
        </dl>
        <table class="mt-5 w-full text-sm">
            <thead><tr class="border-b border-line text-left text-xs text-muted"><th class="py-2">Layanan</th><th class="py-2 text-right">Jumlah</th><th class="py-2 text-right">Harga</th><th class="py-2 text-right">Total</th></tr></thead>
            <tbody>
                @foreach ($order->items as $it)
                    @php($q = $final && $it->actual_qty !== null ? $it->billed_qty : $it->estimated_qty)
                    <tr class="border-b border-line/70"><td class="py-2">{{ $it->service_name }}<br><span class="text-xs text-muted">{{ $it->speed_name }}</span></td><td class="py-2 text-right">{{ qty_fmt($q) }} {{ $it->price_unit }}</td><td class="py-2 text-right">{{ rupiah($it->unit_price) }}</td><td class="py-2 text-right">{{ rupiah($it->line_total) }}</td></tr>
                    @foreach ($it->addons as $a)<tr class="border-b border-line/70 text-xs text-muted"><td class="py-1.5 pl-3" colspan="3">+ {{ $a->name }}{{ $a->unit === 'pcs' ? ' x'.(int) $a->qty : '' }}</td><td class="py-1.5 text-right">{{ $a->total ? rupiah($a->total) : 'Gratis' }}</td></tr>@endforeach
                @endforeach
            </tbody>
        </table>
        <div class="mt-4 ml-auto max-w-xs space-y-1 text-sm">
            @if ($final)
                <div class="flex justify-between"><span class="text-muted">Subtotal</span><span>{{ rupiah($invoice->subtotal) }}</span></div>
                <div class="flex justify-between"><span class="text-muted">Add-on</span><span>{{ rupiah($invoice->addons_total) }}</span></div>
                <div class="flex justify-between border-t border-line pt-2 text-base font-extrabold"><span>Total</span><span>{{ rupiah($invoice->total) }}</span></div>
                <div class="flex justify-between"><span class="text-muted">Dibayar</span><span>{{ rupiah($order->paid_total) }}</span></div>
                <div class="flex justify-between font-semibold"><span>Sisa</span><span>{{ rupiah($order->balance) }}</span></div>
            @else
                <div class="flex justify-between border-t border-line pt-2 text-base font-extrabold"><span>Estimasi total</span><span>{{ rupiah($order->estimated_total) }}</span></div>
            @endif
        </div>
        @unless ($final)<p class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">Ini hanya estimasi. Total final dihitung dari berat aktual setelah penimbangan (kiloan ditagih minimal 5 kg per layanan dan paket).</p>@endunless
        <p class="mt-6 text-center text-xs text-muted">{{ setting('tagline', 'Cucian beres. Hidup lebih santai.') }}</p>
    </div>
</div>
</body>
</html>
