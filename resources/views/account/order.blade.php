@extends('layouts.public')
@section('title', 'Pesanan '.$order->order_no)
@section('content')
@php($hasInvoice = $order->hasInvoice())
<div class="mx-auto max-w-3xl space-y-5 px-4 py-8">
    <a href="{{ route('account.orders.index') }}" class="text-sm font-semibold text-primary">&larr; Semua pesanan</a>
    <div class="card-soft p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div><h1 class="text-2xl font-extrabold tracking-wide">{{ $order->order_no }}</h1>
                @if ($order->arrival_at)<p class="text-sm text-muted">Jadwal datang: {{ wib($order->arrival_at) }}</p>@endif
                @if ($order->status === 'ready_for_pickup')<p class="mt-2 text-sm">Kode pengambilan: <strong class="tracking-widest">{{ $order->pickup_code }}</strong></p>@endif</div>
            <div class="flex flex-col items-end gap-1.5"><x-ui.order-status :status="$order->status" />@if ($hasInvoice)<x-ui.payment-status :status="$order->payment_status" />@endif</div>
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('tracking.show', $order->tracking_token) }}" class="btn-primary btn-sm min-h-11">Lacak, setujui invoice & bayar</a>
            @if ($order->status !== 'cancelled')<a href="{{ route('invoice.show', $order->tracking_token) }}" class="btn-outline btn-sm min-h-11">{{ $hasInvoice ? 'Invoice' : 'Estimasi' }}</a>@endif
        </div>
    </div>
    <div class="card-soft overflow-x-auto p-5 sm:p-6"><h2 class="section-title mb-3">Rincian layanan</h2>@include('tracking.partials.items')</div>
    @if ($canCancel)
        <form method="POST" action="{{ route('account.orders.cancel', $order->tracking_token) }}" class="card-soft p-5 sm:p-6 space-y-3" onsubmit="return confirm('Batalkan pesanan ini?')">
            @csrf
            <h2 class="section-title">Batalkan pesanan</h2>
            <x-form.field label="Alasan" name="reason"><input id="reason" name="reason" class="input" maxlength="255" required></x-form.field>
            <button class="btn-danger btn-sm min-h-11">Batalkan</button>
        </form>
    @endif
</div>
@endsection
