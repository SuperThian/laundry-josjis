@extends('layouts.admin')
@section('title', 'Produksi Laundry')
@section('content')
<x-ui.page-header title="Produksi Laundry" subtitle="Urut berdasarkan deadline terdekat. Pesanan otomatis menjadi Siap Diambil saat semua item selesai." />

<form method="GET" class="card card-pad mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
    <x-form.field label="Cari" class="lg:col-span-2"><input class="input" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="No. pesanan atau nama"></x-form.field>
    <x-form.field label="Tahap"><select name="step" class="input"><option value="">Semua</option>@foreach ($steps as $s)<option value="{{ $s->code }}" @selected(($filters['step'] ?? '') === $s->code)>{{ $s->name }}</option>@endforeach</select></x-form.field>
    <x-form.field label="Status"><select name="status" class="input"><option value="">Semua</option>@foreach (['in_production', 'quality_control', 'packing'] as $s)<option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ \App\Models\Order::STATUS_LABELS[$s] }}</option>@endforeach</select></x-form.field>
    <x-form.field label="Layanan"><select name="service" class="input"><option value="">Semua</option>@foreach ($services as $s)<option value="{{ $s->id }}" @selected(($filters['service'] ?? '') == $s->id)>{{ $s->name }}</option>@endforeach</select></x-form.field>
    <x-form.field label="Deadline"><select name="indicator" class="input"><option value="">Semua</option>@foreach (['late' => 'Terlambat', 'near' => 'Mendekati', 'normal' => 'Normal'] as $k => $l)<option value="{{ $k }}" @selected(($filters['indicator'] ?? '') === $k)>{{ $l }}</option>@endforeach</select></x-form.field>
    <div class="flex gap-2 lg:col-span-6"><button class="btn-primary btn-sm"><i data-lucide="search" class="size-4"></i>Terapkan</button><a href="{{ route('admin.production.index') }}" class="btn-ghost btn-sm">Reset</a></div>
</form>

<div class="mb-4 card overflow-hidden">
    <div class="flex items-center justify-between px-5 pt-4"><h2 class="section-title">Antrian <span class="text-muted">({{ $queue->count() }})</span></h2><p class="text-xs text-muted">Invoice disetujui, belum dimulai</p></div>
    <div class="overflow-x-auto"><table class="tbl mt-3">
        <thead><tr><th>Pesanan</th><th>Pelanggan</th><th>Item</th><th>Deadline</th><th class="text-right">Aksi</th></tr></thead>
        <tbody>
        @forelse ($queue as $o)
            <tr><td><a class="font-semibold text-primary hover:underline" href="{{ route('admin.orders.show', $o) }}">{{ $o->order_no }}</a></td><td>{{ $o->customer_name }}</td>
                <td class="text-xs">@foreach ($o->items as $i){{ $i->service_name }} <span class="text-muted">({{ $i->speed_name }}, {{ qty_fmt($i->billed_qty) }} {{ $i->unit_label }})</span>@if (! $loop->last), @endif @endforeach</td>
                <td><x-ui.deadline :indicator="$o->deadlineIndicator()" :at="$o->deadline_at" /></td>
                <td class="text-right"><form method="POST" action="{{ route('admin.production.start', $o) }}">@csrf<button class="btn-primary btn-sm">Mulai produksi</button></form></td></tr>
        @empty
            <tr><td colspan="5"><x-ui.empty icon="inbox" title="Antrian kosong" text="Pesanan yang invoicenya sudah disetujui akan muncul di sini." class="py-8" /></td></tr>
        @endforelse
        </tbody></table></div>
</div>

<div class="card overflow-hidden">
    <div class="flex items-center justify-between px-5 pt-4"><h2 class="section-title">Diproses <span class="text-muted">({{ $items->total() }} item)</span></h2></div>
    <div class="overflow-x-auto"><table class="tbl mt-3">
        <thead><tr><th>Item</th><th>Pesanan</th><th>Tahapan</th><th>Deadline</th><th class="text-right">Aksi</th></tr></thead>
        <tbody>
        @forelse ($items as $it)
            @php($cur = $it->steps->firstWhere('status', 'in_progress'))
            <tr>
                <td><p class="font-semibold">{{ $it->service_name }}</p><p class="text-[11px] text-muted">{{ $it->speed_name }} · {{ qty_fmt($it->billed_qty) }} {{ $it->unit_label }}</p></td>
                <td><a class="font-semibold text-primary hover:underline" href="{{ route('admin.orders.show', $it->order) }}">{{ $it->order->order_no }}</a><p class="text-[11px] text-muted">{{ $it->order->customer_name }}</p></td>
                <td><div class="flex flex-wrap items-center gap-1">@foreach ($it->steps as $s)
                    <span class="rounded-md px-1.5 py-0.5 text-[10px] font-semibold {{ $s->status === 'done' ? 'bg-emerald-50 text-emerald-700' : ($s->status === 'in_progress' ? 'bg-primary text-white' : 'bg-slate-100 text-slate-500') }}">{{ $s->name }}</span>@endforeach</div></td>
                <td><x-ui.deadline :indicator="$it->deadlineIndicator()" :at="$it->deadline_at" /></td>
                <td class="text-right">@if ($cur)<form method="POST" action="{{ route('admin.production.step', $it) }}">@csrf<button class="btn-accent btn-sm">Selesaikan tahap: {{ $cur->name }}</button></form>@endif</td>
            </tr>
        @empty
            <tr><td colspan="5"><x-ui.empty icon="washing-machine" title="Tidak ada item diproses" text="Item yang sedang dikerjakan akan muncul di sini." class="py-8" /></td></tr>
        @endforelse
        </tbody></table></div>
    {{ $items->links() }}
</div>
@endsection
