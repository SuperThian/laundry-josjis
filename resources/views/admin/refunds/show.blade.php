@extends('layouts.admin')
@section('title', 'Refund '.$order->order_no)
@section('content')
@php($tone = ['requested' => 'amber', 'approved' => 'blue', 'rejected' => 'red', 'completed' => 'green'][$refund->status])
<x-ui.page-header :title="'Refund '.$order->order_no" :subtitle="rupiah($refund->amount)">
    <x-ui.badge :tone="$tone">{{ \App\Models\Refund::STATUS_LABELS[$refund->status] }}</x-ui.badge>
    <a href="{{ route('admin.refunds.index', ['tab' => 'refund']) }}" class="btn-outline btn-sm">Daftar refund</a>
    <a href="{{ route('admin.orders.show', $order) }}" class="btn-outline btn-sm">Pesanan</a>
</x-ui.page-header>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="card card-pad space-y-3 text-sm lg:col-span-2">
        <dl class="grid grid-cols-2 gap-3 text-xs sm:grid-cols-3">
            <div><dt class="text-muted">Pelanggan</dt><dd class="font-semibold">{{ $order->customer_name }}</dd></div>
            <div><dt class="text-muted">Status pesanan</dt><dd><x-ui.order-status :status="$order->status" /></dd></div>
            <div><dt class="text-muted">Pembayaran</dt><dd><x-ui.payment-status :status="$order->payment_status" /></dd></div>
            <div><dt class="text-muted">Total dibayar</dt><dd class="font-semibold">{{ rupiah($order->paid_total) }}</dd></div>
            <div><dt class="text-muted">Diajukan</dt><dd>{{ wib($refund->created_at, 'd M, H.i') }} · {{ $refund->requester?->name }}</dd></div>
            @if ($refund->decided_at)<div><dt class="text-muted">Diputuskan</dt><dd>{{ wib($refund->decided_at, 'd M, H.i') }} · {{ $refund->decider?->name }}</dd></div>@endif
        </dl>
        <div><p class="text-xs text-muted">Alasan</p><p>{{ $refund->reason }}</p></div>
        @if ($refund->decision_note)<div><p class="text-xs text-muted">Catatan keputusan</p><p>{{ $refund->decision_note }}</p></div>@endif
        @if ($refund->status === 'completed')<div class="rounded-xl bg-emerald-50 p-3 text-xs text-emerald-800">Diselesaikan {{ wib($refund->completed_at, 'd M, H.i') }} oleh {{ $completedBy?->name }} · {{ \App\Models\Refund::METHOD_LABELS[$refund->method] ?? $refund->method }}@if ($refund->reference) · Ref: {{ $refund->reference }}@endif @if ($refund->is_sandbox) · Simulasi Sandbox, bukan uang sungguhan @endif</div>@endif
    </div>
    <div class="space-y-4">
        @if ($refund->status === 'requested')
            @can('refunds.approve')
            <form method="POST" action="{{ route('admin.refunds.decide', $refund) }}" class="card card-pad space-y-3" x-data="{ d: 'approve' }">@csrf
                <h2 class="section-title">Keputusan Super Admin</h2>
                <select name="decision" class="input" x-model="d"><option value="approve">Setujui</option><option value="reject">Tolak</option></select>
                <textarea name="note" class="input" rows="3" placeholder="Catatan (wajib bila menolak)" :required="d === 'reject'"></textarea>
                <button class="btn-primary w-full">Simpan keputusan</button>
            </form>
            @else<div class="card card-pad text-xs text-muted">Menunggu persetujuan Super Admin.</div>@endcan
        @elseif ($refund->status === 'approved')
            @can('refunds.approve')
            <form method="POST" action="{{ route('admin.refunds.complete', $refund) }}" class="card card-pad space-y-3" x-data="{ m: 'transfer' }" onsubmit="return confirm('Konfirmasi dana sudah dikembalikan?')">@csrf
                <h2 class="section-title">Selesaikan refund</h2>
                <select name="method" class="input" x-model="m"><option value="cash">Tunai</option><option value="transfer">Transfer manual</option><option value="midtrans_sandbox">Simulasi Midtrans Sandbox</option></select>
                <p x-show="m === 'cash' && {{ $shift ? 'false' : 'true' }}" class="rounded-lg bg-amber-50 p-2 text-xs text-amber-800">Refund tunai perlu shift terbuka. <a class="font-bold underline" href="{{ route('admin.shifts.index') }}">Buka shift</a>.</p>
                <input class="input" name="reference" x-show="m !== 'cash'" placeholder="Bukti / referensi pengembalian" maxlength="200">
                <button class="btn-primary w-full">Dana sudah dikembalikan</button>
            </form>
            @else<div class="card card-pad text-xs text-muted">Disetujui. Menunggu Super Admin menyelesaikan pengembalian dana.</div>@endcan
        @endif
    </div>
</div>
@endsection
