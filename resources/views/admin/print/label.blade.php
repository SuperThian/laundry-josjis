<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Label {{ $order->order_no }}</title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; background: #eef1f7; font-family: 'Plus Jakarta Sans', Arial, sans-serif; color: #10214b; font-size: 12px; }
    .bar { display: flex; gap: 8px; justify-content: center; padding: 12px; background: #fff; border-bottom: 1px solid #e3e8f2; }
    .bar button, .bar a { font: inherit; font-weight: 600; padding: 8px 14px; border-radius: 10px; border: 1px solid #e3e8f2; background: #fff; color: #10214b; cursor: pointer; text-decoration: none; }
    .bar .primary { background: #1746d1; color: #fff; border-color: #1746d1; }
    .label { width: 80mm; margin: 16px auto; padding: 4mm; background: #fff; border: 1px dashed #99a3bd; display: flex; gap: 4mm; }
    .qr svg { width: 28mm; height: 28mm; display: block; }
    .no { font-size: 15px; font-weight: 800; letter-spacing: .5px; } .muted { color: #55607a; } p { margin: 2px 0; }
    @page { size: 80mm auto; margin: 0; }
    @media print { body { background: #fff; } .bar { display: none; } .label { margin: 0; border: 0; } }
</style>
</head>
<body>
<div class="bar">
    <button class="primary" onclick="window.print()">Cetak label</button>
    <a href="{{ route('admin.orders.show', $order) }}">Kembali ke pesanan</a>
    <a href="{{ route('admin.orders.nota', $order) }}">Nota</a>
</div>
<div class="label">
    <div class="qr">{!! $qr !!}</div>
    <div style="min-width:0">
        <p class="no">{{ $order->order_no }}</p>
        <p style="font-weight:700">{{ $order->customer_name }}</p>
        @foreach ($order->items as $it)<p class="muted">{{ $it->service_name }} · {{ $it->speed_name }}</p>@endforeach
        <p style="margin-top:4px"><b>Deadline:</b> {{ $order->deadline_at ? wib($order->deadline_at, 'd M, H.i') : 'menunggu invoice' }}</p>
        <p class="muted">Diterima {{ ($order->received_at ?? $order->created_at)->timezone('Asia/Jakarta')->format('d/m H.i') }}</p>
    </div>
</div>
</body>
</html>
