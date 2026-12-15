@extends('layouts.admin')
@section('title', 'Pembayaran')
@section('content')
<x-ui.page-header title="Pembayaran" subtitle="Riwayat seluruh pembayaran. Pembayaran Midtrans Sandbox bukan uang sungguhan dan dipisahkan dari pendapatan." />

<div class="mb-4 grid gap-3 sm:grid-cols-3">
    <div class="card card-pad"><p class="text-xs text-muted">Uang diterima (nyata)</p><p class="mt-1 text-xl font-extrabold text-emerald-700">{{ rupiah($totals->real_total) }}</p><p class="text-[11px] text-muted">Tunai, transfer manual</p></div>
    <div class="card card-pad"><p class="text-xs text-muted">Midtrans Sandbox (bukan uang sungguhan)</p><p class="mt-1 text-xl font-extrabold text-amber-600">{{ rupiah($totals->sandbox_total) }}</p><p class="text-[11px] text-muted">Dilaporkan terpisah</p></div>
    <div class="card card-pad"><p class="text-xs text-muted">Menunggu pembayaran</p><p class="mt-1 text-xl font-extrabold">{{ rupiah($totals->pending_total) }}</p><p class="text-[11px] text-muted">Belum diterima</p></div>
</div>

<form method="GET" class="card card-pad mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
    <x-form.field label="No. pesanan"><input class="input" name="q" value="{{ $filters['q'] ?? '' }}"></x-form.field>
    <x-form.field label="Metode"><select name="method" class="input"><option value="">Semua</option>@foreach (\App\Models\Payment::METHOD_LABELS as $k => $l)<option value="{{ $k }}" @selected(($filters['method'] ?? '') === $k)>{{ $l }}</option>@endforeach</select></x-form.field>
    <x-form.field label="Status"><select name="status" class="input"><option value="">Semua</option>@foreach (\App\Models\Payment::STATUS_LABELS as $k => $l)<option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $l }}</option>@endforeach</select></x-form.field>
    <x-form.field label="Sandbox"><select name="sandbox" class="input"><option value="">Semua</option><option value="yes" @selected(($filters['sandbox'] ?? '') === 'yes')>Ya</option><option value="no" @selected(($filters['sandbox'] ?? '') === 'no')>Tidak</option></select></x-form.field>
    <x-form.field label="Dari"><input type="date" class="input" name="from" value="{{ $filters['from'] ?? '' }}"></x-form.field>
    <x-form.field label="Sampai"><input type="date" class="input" name="to" value="{{ $filters['to'] ?? '' }}"></x-form.field>
    <div class="flex items-center gap-3 sm:col-span-2 lg:col-span-6"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="ganda" value="1" @checked(! empty($filters['ganda'])) class="rounded border-line text-primary">Hanya pembayaran ganda</label>
        <button class="btn-primary btn-sm"><i data-lucide="search" class="size-4"></i>Terapkan</button><a href="{{ route('admin.payments.index') }}" class="btn-ghost btn-sm">Reset</a></div>
</form>

<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="tbl">
    <thead><tr>@include('admin.orders._th', ['col' => 'created_at', 'label' => 'Waktu'])<th>Pesanan</th>@include('admin.orders._th', ['col' => 'method', 'label' => 'Metode'])<th>Referensi</th>@include('admin.orders._th', ['col' => 'status', 'label' => 'Status'])@include('admin.orders._th', ['col' => 'amount', 'label' => 'Nominal', 'class' => 'text-right'])<th>Dicatat</th></tr></thead>
    <tbody>
    @forelse ($payments as $p)
        <tr><td class="whitespace-nowrap text-xs">{{ wib($p->paid_at ?? $p->created_at, 'd M Y, H.i') }}</td>
            <td><a class="font-semibold text-primary hover:underline" href="{{ route('admin.orders.show', $p->order) }}">{{ $p->order->order_no }}</a><p class="text-[11px] text-muted">{{ $p->order->customer_name }}</p></td>
            <td>{{ $p->method_label }}@if ($p->is_sandbox) <x-ui.badge tone="amber">Sandbox</x-ui.badge>@endif @if ($p->payment_type)<p class="text-[11px] text-muted">{{ str_replace('_', ' ', $p->payment_type) }}</p>@endif</td>
            <td class="max-w-[200px] break-all text-xs">{{ $p->midtrans_order_id ?: $p->reference ?: '-' }}</td>
            <td><x-ui.badge :tone="['paid' => 'green', 'pending' => 'amber', 'failed' => 'red', 'expired' => 'gray', 'duplicate' => 'red'][$p->status] ?? 'gray'">{{ \App\Models\Payment::STATUS_LABELS[$p->status] ?? $p->status }}</x-ui.badge>
                @if ($p->status === 'duplicate' || str_starts_with((string) $p->note, 'Pembayaran ganda'))<x-ui.badge tone="red" class="mt-1">Pembayaran ganda</x-ui.badge>@endif</td>
            <td class="text-right font-semibold">{{ rupiah($p->amount) }}</td><td class="text-xs">{{ $p->receiver?->name ?? '-' }}</td></tr>
    @empty<tr><td colspan="7"><x-ui.empty icon="wallet" title="Tidak ada pembayaran" text="Ubah filter atau tunggu pembayaran masuk." /></td></tr>@endforelse
    </tbody></table></div>{{ $payments->links() }}</div>
@endsection
