<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Nota {{ $order->order_no }}</title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; background: #eef1f7; font-family: 'Plus Jakarta Sans', Arial, sans-serif; color: #10214b; font-size: 12px; }
    .bar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: center; padding: 12px; background: #fff; border-bottom: 1px solid #e3e8f2; }
    .bar button, .bar a { font: inherit; font-weight: 600; padding: 8px 14px; border-radius: 10px; border: 1px solid #e3e8f2; background: #fff; color: #10214b; cursor: pointer; text-decoration: none; }
    .bar button.on, .bar button.primary { background: #1746d1; color: #fff; border-color: #1746d1; }
    #paper { width: 80mm; margin: 16px auto; padding: 5mm 4mm; background: #fff; box-shadow: 0 1px 6px rgba(16,33,75,.12); }
    #paper.w58 { width: 58mm; padding: 4mm 3mm; font-size: 10.5px; }
    h1 { font-size: 15px; margin: 0; text-align: center; }
    .c { text-align: center; } .muted { color: #55607a; }
    hr { border: 0; border-top: 1px dashed #99a3bd; margin: 7px 0; }
    table { width: 100%; border-collapse: collapse; }
    td { vertical-align: top; padding: 1.5px 0; } td.r { text-align: right; white-space: nowrap; padding-left: 6px; }
    .b { font-weight: 700; } .big { font-size: 14px; }
    .qr { display: flex; justify-content: center; margin: 6px 0; } .qr svg { width: 26mm; height: 26mm; }
    .code { font-family: monospace; font-size: 16px; letter-spacing: 3px; font-weight: 800; }
    #paper, #paper td { overflow-wrap: anywhere; word-break: break-word; }
    #paper.w58 .code { font-size: 13px; letter-spacing: 2px; } #paper.w58 .qr svg { width: 22mm; height: 22mm; } #paper.w58 h1 { font-size: 13px; }
    tr, .qr, hr { break-inside: avoid; page-break-inside: avoid; }
    @media print {
        html, body { background: #fff; margin: 0; padding: 0; width: auto; } .bar { display: none; }
        #paper { margin: 0; box-shadow: none; max-width: 100%; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
<style id="page-size">@page { size: 80mm auto; margin: 0; }</style>
</head>
<body>
<div class="bar">
    <span class="b">Lebar kertas:</span>
    <button type="button" data-w="58">58 mm</button>
    <button type="button" data-w="80" class="on">80 mm</button>
    <button type="button" class="primary" onclick="window.print()">Cetak</button>
    <a href="{{ route('admin.orders.show', $order) }}">Kembali ke pesanan</a>
    <a href="{{ route('admin.orders.label', $order) }}">Label</a>
</div>

<div id="paper">
    <h1>{{ setting('business_name', 'Laundry Josjis') }}</h1>
    <p class="c muted" style="margin:2px 0">{{ setting('tagline', 'Cucian beres. Hidup lebih santai.') }}</p>
    @if (setting('contact_address'))<p class="c muted" style="margin:2px 0">{{ setting('contact_address') }}</p>@endif
    @if (setting('contact_phone'))<p class="c muted" style="margin:2px 0">Telp {{ setting('contact_phone') }}</p>@endif
    <hr>
    <table>
        <tr><td>No. Pesanan</td><td class="r b">{{ $order->order_no }}</td></tr>
        <tr><td>Tanggal</td><td class="r">{{ ($order->received_at ?? $order->created_at)->timezone('Asia/Jakarta')->format('d/m/Y H.i') }}</td></tr>
        <tr><td>Pelanggan</td><td class="r">{{ $order->customer_name }}</td></tr>
        @if ($order->deadline_at)<tr><td>Estimasi selesai</td><td class="r">{{ $order->deadline_at->timezone('Asia/Jakarta')->format('d/m H.i') }}</td></tr>@endif
    </table>
    <hr>
    @foreach ($order->items as $it)
        <p class="b" style="margin:3px 0 0">{{ $it->service_name }} <span class="muted" style="font-weight:400">· {{ $it->speed_name }}</span></p>
        <table>
            <tr><td>
                @if ($it->billed_qty !== null){{ qty_fmt($it->billed_qty) }} {{ $it->unit_label }} x {{ rupiah($it->unit_price) }}
                @else Est. {{ qty_fmt($it->estimated_qty) }} {{ $it->unit_label }} x {{ rupiah($it->unit_price) }}@endif
                </td><td class="r">{{ rupiah($it->line_total) }}</td></tr>
            @if ($it->actual_qty !== null && (float) $it->billed_qty > (float) $it->actual_qty)<tr><td colspan="2" class="muted">Aktual {{ qty_fmt($it->actual_qty) }} {{ $it->unit_label }}, minimum {{ qty_fmt($it->min_qty) }} {{ $it->unit_label }}</td></tr>@endif
            @foreach ($it->addons as $a)<tr><td class="muted">+ {{ $a->name }}</td><td class="r">{{ rupiah($a->total) }}</td></tr>@endforeach
        </table>
    @endforeach
    <hr>
    @php($final = $order->total > 0)
    <table>
        @if ($final)
            <tr><td>Layanan</td><td class="r">{{ rupiah($order->subtotal) }}</td></tr>
            <tr><td>Add-on</td><td class="r">{{ rupiah($order->addons_total) }}</td></tr>
            <tr class="b big"><td>TOTAL</td><td class="r">{{ rupiah($order->total) }}</td></tr>
            <tr><td>Dibayar</td><td class="r">{{ rupiah($order->paid_total) }}</td></tr>
            @if ($order->refunded_total)<tr><td>Refund</td><td class="r">-{{ rupiah($order->refunded_total) }}</td></tr>@endif
            <tr class="b"><td>Sisa tagihan</td><td class="r">{{ rupiah($order->balance) }}</td></tr>
        @else
            <tr class="b big"><td>ESTIMASI</td><td class="r">{{ rupiah($order->estimated_total) }}</td></tr>
            <tr><td colspan="2" class="muted">Total final diterbitkan setelah cucian ditimbang.</td></tr>
        @endif
        <tr><td>Status bayar</td><td class="r b">{{ $order->payment_label }}@if ($order->payment_term === 'on_pickup' && $order->balance > 0) (saat ambil)@endif</td></tr>
    </table>
    <hr>
    <p class="c" style="margin:2px 0">Kode pengambilan</p>
    <p class="c code" style="margin:2px 0">{{ $order->pickup_code }}</p>
    <div class="qr">{!! $qr !!}</div>
    <p class="c muted" style="margin:2px 0">Scan untuk melacak pesanan</p>
    <hr>
    <p class="c muted" style="margin:2px 0">Cucian diambil di outlet. Tunjukkan kode pengambilan ini.<br>Terima kasih telah mencuci di {{ setting('business_name', 'Laundry Josjis') }}.</p>
</div>

<script>
    (function () {
        const paper = document.getElementById('paper'), page = document.getElementById('page-size');
        const buttons = document.querySelectorAll('[data-w]');
        function setW(w) {
            paper.classList.toggle('w58', w === '58');
            // Chrome mengabaikan tinggi "auto" pada @page (jatuh ke Letter) -> hitung tinggi dari isi nota.
            const h = Math.ceil(paper.getBoundingClientRect().height * 25.4 / 96) + 2;
            page.textContent = '@page { size: ' + w + 'mm ' + h + 'mm; margin: 0; }';
            buttons.forEach(b => b.classList.toggle('on', b.dataset.w === w));
            try { localStorage.setItem('nota-width', w); } catch (e) {}
        }
        buttons.forEach(b => b.addEventListener('click', () => setW(b.dataset.w)));
        let saved = null; try { saved = localStorage.getItem('nota-width'); } catch (e) {}
        setW(saved === '58' ? '58' : '80');
        window.addEventListener('load', () => setW(paper.classList.contains('w58') ? '58' : '80'));
        @if (request()->boolean('print')) window.addEventListener('load', () => setTimeout(() => window.print(), 300)); @endif
    })();
</script>
</body>
</html>
