@extends('layouts.admin')
@section('title', 'Pembatalan & Refund')
@section('content')
<x-ui.page-header title="Pembatalan & Refund" :subtitle="$pending.' refund menunggu proses'" />
<div class="mb-4 flex gap-2 text-sm">
    <a href="{{ route('admin.refunds.index', ['tab' => 'pembatalan']) }}" class="rounded-full border px-4 py-1.5 font-semibold {{ $tab === 'pembatalan' ? 'border-primary bg-primary text-white' : 'border-line bg-white' }}">Pembatalan</a>
    <a href="{{ route('admin.refunds.index', ['tab' => 'refund']) }}" class="rounded-full border px-4 py-1.5 font-semibold {{ $tab === 'refund' ? 'border-primary bg-primary text-white' : 'border-line bg-white' }}">Pengajuan refund</a>
</div>

<form method="GET" class="card card-pad mb-4 flex flex-wrap items-end gap-3"><input type="hidden" name="tab" value="{{ $tab }}">
    <div class="min-w-[200px] flex-1"><label class="label">Cari</label><input class="input" name="q" value="{{ $term }}" placeholder="No. pesanan atau nama"></div>
    @if ($tab === 'refund')<div><label class="label">Status</label><select name="status" class="input"><option value="">Semua</option>@foreach (\App\Models\Refund::STATUS_LABELS as $k => $l)<option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>@endforeach</select></div>
    @else<label class="flex items-center gap-2 pb-2.5 text-sm"><input type="checkbox" name="perlu" value="1" @checked($onlyNeeds) class="rounded border-line text-primary">Hanya yang perlu refund</label>@endif
    <button class="btn-primary btn-sm"><i data-lucide="search" class="size-4"></i>Terapkan</button>
</form>

<div class="card overflow-hidden"><div class="overflow-x-auto">
@if ($tab === 'pembatalan')
<table class="tbl"><thead><tr><th>Pesanan</th><th>Pelanggan</th><th>Status</th><th>Alasan</th><th>Pembayaran</th><th class="text-right">Dibayar</th><th class="text-right">Dapat direfund</th><th></th></tr></thead><tbody>
@forelse ($orders as $o)
    @php($rf = $refundable[$o->id] ?? 0)
    <tr><td><a class="font-semibold text-primary hover:underline" href="{{ route('admin.orders.show', $o) }}">{{ $o->order_no }}</a><p class="text-[11px] text-muted">{{ wib($o->cancelled_at ?? $o->no_show_at, 'd M, H.i') }}</p></td>
        <td>{{ $o->customer_name }}</td><td><x-ui.order-status :status="$o->status" /></td><td class="max-w-[220px] truncate text-xs">{{ $o->cancel_reason ?: ($o->status === 'no_show' ? 'Tidak datang' : '-') }}</td>
        <td><x-ui.payment-status :status="$o->payment_status" />@if ($rf > 0)<x-ui.badge tone="red" class="mt-1">Perlu refund</x-ui.badge>@endif</td>
        <td class="text-right">{{ rupiah($o->paid_total) }}</td><td class="text-right font-semibold">{{ rupiah($rf) }}</td>
        <td class="text-right">@if ($rf > 0)<a class="btn-outline btn-sm" href="{{ route('admin.orders.show', $o) }}#refund">Ajukan refund</a>@endif</td></tr>
@empty<tr><td colspan="8"><x-ui.empty icon="undo-2" title="Tidak ada pembatalan" text="Pesanan dibatalkan dan No Show tampil di sini." /></td></tr>@endforelse
</tbody></table>
@else
<table class="tbl"><thead><tr><th>Pesanan</th><th>Pelanggan</th><th class="text-right">Nominal</th><th>Status</th><th>Diajukan</th><th>Alasan</th><th></th></tr></thead><tbody>
@forelse ($refunds as $rf)
    <tr><td><a class="font-semibold text-primary hover:underline" href="{{ route('admin.orders.show', $rf->order) }}">{{ $rf->order->order_no }}</a></td><td>{{ $rf->order->customer_name }}</td>
        <td class="text-right font-semibold">{{ rupiah($rf->amount) }}</td>
        <td><x-ui.badge :tone="['requested' => 'amber', 'approved' => 'blue', 'rejected' => 'red', 'completed' => 'green'][$rf->status]">{{ \App\Models\Refund::STATUS_LABELS[$rf->status] }}</x-ui.badge>@if ($rf->is_sandbox) <x-ui.badge tone="amber">Sandbox</x-ui.badge>@endif</td>
        <td class="whitespace-nowrap text-xs">{{ wib($rf->created_at, 'd M, H.i') }}<p class="text-muted">{{ $rf->requester?->name }}</p></td><td class="max-w-[220px] truncate text-xs">{{ $rf->reason }}</td>
        <td class="text-right"><a class="btn-outline btn-sm" href="{{ route('admin.refunds.show', $rf) }}">Detail</a></td></tr>
@empty<tr><td colspan="7"><x-ui.empty icon="undo-2" title="Belum ada pengajuan refund" text="Ajukan refund dari halaman pesanan yang sudah dibayar." /></td></tr>@endforelse
</tbody></table>
@endif
</div>{{ ($tab === 'pembatalan' ? $orders : $refunds)->links() }}</div>
@endsection
