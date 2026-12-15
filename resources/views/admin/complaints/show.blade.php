@extends('layouts.admin')
@section('title', 'Tiket '.$c->ticket_no)
@section('content')
<x-ui.page-header :title="$c->ticket_no" :subtitle="\App\Models\Complaint::TYPE_LABELS[$c->type] ?? $c->type">
    <a href="{{ route('admin.complaints.index') }}" class="btn-outline btn-sm"><i data-lucide="arrow-left" class="size-4"></i>Daftar tiket</a>
</x-ui.page-header>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="card card-pad lg:col-span-2">
        <p class="text-xs text-muted">Subjek</p><p class="font-bold">{{ $c->subject }}</p>
        <p class="mt-4 text-xs text-muted">Pesan pelanggan</p><p class="whitespace-pre-line text-sm">{{ $c->message }}</p>
        <dl class="mt-4 grid grid-cols-2 gap-2 border-t border-line pt-4 text-xs sm:grid-cols-4">
            <div><dt class="text-muted">Nama</dt><dd class="font-semibold">{{ $c->name }}</dd></div>
            <div><dt class="text-muted">HP</dt><dd>{{ $c->phone ?: '-' }}</dd></div>
            <div><dt class="text-muted">Email</dt><dd class="break-all">{{ $c->email ?: '-' }}</dd></div>
            <div><dt class="text-muted">Masuk</dt><dd>{{ wib($c->created_at, 'd M, H.i') }}</dd></div>
        </dl>
        @if ($c->order)
            <div class="mt-4 rounded-xl border border-line p-3 text-sm"><div class="flex items-center justify-between"><a class="font-semibold text-primary hover:underline" href="{{ route('admin.orders.show', $c->order) }}">{{ $c->order->order_no }}</a><x-ui.order-status :status="$c->order->status" /></div>
                <p class="mt-1 text-xs text-muted">{{ $c->order->items->pluck('service_name')->join(', ') }} · {{ rupiah($c->order->total ?: $c->order->estimated_total) }} · <x-ui.payment-status :status="$c->order->payment_status" /></p></div>
        @endif
    </div>
    <div class="space-y-4">
        <form method="POST" action="{{ route('admin.complaints.update', $c) }}" class="card card-pad space-y-3">@csrf @method('PUT')
            <h2 class="section-title">Penanganan</h2>
            <x-form.field label="Status" name="status"><select name="status" class="input">@foreach (\App\Models\Complaint::STATUS_LABELS as $k => $l)<option value="{{ $k }}" @selected(old('status', $c->status) === $k)>{{ $l }}</option>@endforeach</select></x-form.field>
            <x-form.field label="Catatan penyelesaian" name="resolution" hint="Wajib saat Selesai atau Ditolak."><textarea name="resolution" rows="4" class="input">{{ old('resolution', $c->resolution) }}</textarea></x-form.field>
            @if ($c->handler)<p class="text-xs text-muted">Ditangani oleh {{ $c->handler->name }}@if ($c->resolved_at), {{ wib($c->resolved_at, 'd M, H.i') }}@endif</p>@endif
            <button class="btn-primary w-full">Simpan</button>
        </form>
        @if ($canCancel)
            <div class="card card-pad"><h2 class="section-title mb-1">Permintaan pembatalan</h2><p class="mb-3 text-xs text-muted">Pesanan masih dapat dibatalkan. Bila sudah dibayar, ajukan refund setelahnya.</p>
                <form method="POST" action="{{ route('admin.complaints.cancel-order', $c) }}" onsubmit="return confirm('Batalkan pesanan {{ $c->order->order_no }}?')">@csrf<button class="btn-danger w-full">Batalkan pesanan</button></form></div>
        @elseif ($c->type === 'cancellation_request' && $c->order)
            <div class="card card-pad text-xs text-muted">Pesanan berstatus {{ $c->order->status_label }} dan tidak dapat dibatalkan lagi.</div>
        @endif
    </div>
</div>
@endsection
