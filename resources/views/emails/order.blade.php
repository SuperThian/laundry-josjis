@extends('emails.layout')
@section('title', 'Pesanan '.$order->order_no)
@section('body')
@php($hasInvoice = in_array($kind, ['invoice_issued', 'payment_received', 'ready_for_pickup', 'refund_completed'], true))
<p style="margin:0 0 6px;font-size:13px;color:#64708A;">Halo {{ $order->customer_name }},</p>
<p style="margin:0 0 18px;font-size:15px;line-height:1.6;">{{ $intro }}</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7FB;border-radius:10px;margin-bottom:18px;">
<tr><td style="padding:14px 16px;font-size:13px;color:#64708A;">Nomor pesanan<br><span style="font-size:18px;font-weight:800;color:#10214B;letter-spacing:.5px;">{{ $order->order_no }}</span></td>
@if (in_array($kind, ['booking_created', 'booking_confirmed', 'ready_for_pickup'], true))
<td style="padding:14px 16px;font-size:13px;color:#64708A;" align="right">Kode pengambilan<br><span style="font-size:18px;font-weight:800;color:#10214B;letter-spacing:2px;">{{ $order->pickup_code }}</span></td>
@endif
</tr>
@if ($order->arrival_at && in_array($kind, ['booking_created', 'booking_confirmed', 'arrival_reminder'], true))
<tr><td colspan="2" style="padding:0 16px 14px;font-size:13px;color:#10214B;">Jadwal kedatangan: <strong>{{ wib($order->arrival_at) }}</strong></td></tr>
@endif
</table>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;border-collapse:collapse;">
<tr style="color:#64708A;text-align:left;"><th style="padding:8px 0;border-bottom:1px solid #E3E8F2;">Layanan</th><th style="padding:8px 0;border-bottom:1px solid #E3E8F2;text-align:right;">Jumlah</th><th style="padding:8px 0;border-bottom:1px solid #E3E8F2;text-align:right;">Total</th></tr>
@foreach ($order->items as $it)
@php($q = $hasInvoice && $it->actual_qty !== null ? $it->billed_qty : $it->estimated_qty)
<tr><td style="padding:9px 0;border-bottom:1px solid #E3E8F2;">{{ $it->service_name }}<br><span style="font-size:12px;color:#64708A;">{{ $it->speed_name }}@if ($it->addons->isNotEmpty()) + {{ $it->addons->pluck('name')->implode(', ') }}@endif</span></td>
<td style="padding:9px 0;border-bottom:1px solid #E3E8F2;text-align:right;white-space:nowrap;">{{ qty_fmt($q) }} {{ $it->price_unit }}</td>
<td style="padding:9px 0;border-bottom:1px solid #E3E8F2;text-align:right;white-space:nowrap;">{{ rupiah($it->line_total + $it->addons_total) }}</td></tr>
@endforeach
<tr><td colspan="2" style="padding:12px 0 0;font-weight:800;">{{ $order->total > 0 && $hasInvoice ? 'Total final' : 'Estimasi total' }}</td><td style="padding:12px 0 0;text-align:right;font-weight:800;">{{ rupiah($order->total > 0 && $hasInvoice ? $order->total : $order->estimated_total) }}</td></tr>
@if ($kind === 'payment_received')<tr><td colspan="2" style="padding:4px 0;color:#64708A;">Sudah dibayar</td><td style="padding:4px 0;text-align:right;">{{ rupiah($order->paid_total) }}</td></tr>@endif
</table>
@if (! $hasInvoice && $kind !== 'cancelled')<p style="margin:12px 0 0;font-size:12px;color:#64708A;">Harga di atas adalah estimasi. Total final dihitung dari berat aktual setelah penimbangan.</p>@endif

<table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0 8px;"><tr><td style="background:#1746D1;border-radius:10px;">
    <a href="{{ $trackUrl }}" style="display:inline-block;padding:12px 22px;color:#ffffff;font-weight:700;font-size:14px;text-decoration:none;">Lihat status pesanan</a>
</td></tr></table>
<p style="margin:0;font-size:12px;color:#64708A;word-break:break-all;">Atau buka tautan: {{ $trackUrl }}</p>
@endsection
