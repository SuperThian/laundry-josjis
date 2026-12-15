@extends('layouts.admin')
@section('title', 'Komplain')
@section('content')
<x-ui.page-header title="Komplain" :subtitle="$counts.' tiket belum selesai'" />
<form method="GET" class="card card-pad mb-4 grid gap-3 sm:grid-cols-4">
    <x-form.field label="Cari" class="sm:col-span-2"><input class="input" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tiket, nama, subjek, no. pesanan"></x-form.field>
    <x-form.field label="Status"><select name="status" class="input"><option value="">Semua</option>@foreach (\App\Models\Complaint::STATUS_LABELS as $k => $l)<option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $l }}</option>@endforeach</select></x-form.field>
    <x-form.field label="Jenis"><select name="type" class="input"><option value="">Semua</option>@foreach (\App\Models\Complaint::TYPE_LABELS as $k => $l)<option value="{{ $k }}" @selected(($filters['type'] ?? '') === $k)>{{ $l }}</option>@endforeach</select></x-form.field>
    <div class="flex gap-2 sm:col-span-4"><button class="btn-primary btn-sm"><i data-lucide="search" class="size-4"></i>Terapkan</button><a href="{{ route('admin.complaints.index') }}" class="btn-ghost btn-sm">Reset</a></div>
</form>
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="tbl">
    <thead><tr>@include('admin.orders._th', ['col' => 'ticket_no', 'label' => 'Tiket'])<th>Jenis</th><th>Pelanggan</th><th>Subjek</th><th>Pesanan</th>@include('admin.orders._th', ['col' => 'status', 'label' => 'Status'])@include('admin.orders._th', ['col' => 'created_at', 'label' => 'Masuk'])</tr></thead>
    <tbody>
    @forelse ($complaints as $c)
        <tr><td><a class="font-semibold text-primary hover:underline" href="{{ route('admin.complaints.show', $c) }}">{{ $c->ticket_no }}</a></td>
            <td><x-ui.badge :tone="$c->type === 'cancellation_request' ? 'amber' : 'gray'">{{ \App\Models\Complaint::TYPE_LABELS[$c->type] ?? $c->type }}</x-ui.badge></td>
            <td>{{ $c->name }}<p class="text-[11px] text-muted">{{ $c->phone ?: $c->email }}</p></td><td class="max-w-[260px] truncate">{{ $c->subject }}</td>
            <td>{{ $c->order?->order_no ?? '-' }}</td>
            <td><x-ui.badge :tone="['open' => 'red', 'in_review' => 'amber', 'resolved' => 'green', 'rejected' => 'gray'][$c->status] ?? 'gray'">{{ \App\Models\Complaint::STATUS_LABELS[$c->status] ?? $c->status }}</x-ui.badge></td>
            <td class="whitespace-nowrap text-xs text-muted">{{ wib($c->created_at, 'd M, H.i') }}</td></tr>
    @empty
        <tr><td colspan="7"><x-ui.empty icon="message-square-warning" title="Tidak ada tiket" text="Komplain dan permintaan pembatalan dari pelanggan muncul di sini." /></td></tr>
    @endforelse
    </tbody></table></div>{{ $complaints->links() }}</div>
@endsection
