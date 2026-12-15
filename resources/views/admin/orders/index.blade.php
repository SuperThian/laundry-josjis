@extends('layouts.admin')
@section('title', 'Pemesanan')
@section('content')
<x-ui.page-header title="Pemesanan" subtitle="Semua pesanan dari website, kasir, dan WhatsApp.">
    @can('pos.use')<a href="{{ route('admin.pos') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="size-4"></i>Transaksi baru</a>@endcan
</x-ui.page-header>

<form method="GET" class="card card-pad mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <x-form.field label="Cari" class="lg:col-span-2"><input class="input" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="No. order, nama, HP, kode pengambilan"></x-form.field>
    <x-form.field label="Status kerja"><select name="status" class="input"><option value="">Semua</option>@foreach (\App\Models\Order::STATUS_LABELS as $k => $l)<option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $l }}</option>@endforeach</select></x-form.field>
    <x-form.field label="Status pembayaran"><select name="payment_status" class="input"><option value="">Semua</option>@foreach (\App\Models\Order::PAYMENT_LABELS as $k => $l)<option value="{{ $k }}" @selected(($filters['payment_status'] ?? '') === $k)>{{ $l }}</option>@endforeach</select></x-form.field>
    <x-form.field label="Sumber"><select name="source" class="input"><option value="">Semua</option>@foreach (\App\Models\Order::SOURCE_LABELS as $k => $l)<option value="{{ $k }}" @selected(($filters['source'] ?? '') === $k)>{{ $l }}</option>@endforeach</select></x-form.field>
    <x-form.field label="Deadline"><select name="deadline" class="input"><option value="">Semua</option>@foreach (['late' => 'Terlambat', 'near' => 'Mendekati deadline', 'normal' => 'Normal'] as $k => $l)<option value="{{ $k }}" @selected(($filters['deadline'] ?? '') === $k)>{{ $l }}</option>@endforeach</select></x-form.field>
    <x-form.field label="Dari tanggal"><input type="date" name="from" class="input" value="{{ $filters['from'] ?? '' }}"></x-form.field>
    <x-form.field label="Sampai"><input type="date" name="to" class="input" value="{{ $filters['to'] ?? '' }}"></x-form.field>
    <div class="flex gap-2 sm:col-span-2 lg:col-span-4"><button class="btn-primary btn-sm"><i data-lucide="search" class="size-4"></i>Terapkan</button><a href="{{ route('admin.orders.index') }}" class="btn-ghost btn-sm">Reset</a></div>
</form>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
    <table class="tbl">
        <thead><tr>
            @include('admin.orders._th', ['col' => 'order_no', 'label' => 'No. Pesanan'])
            @include('admin.orders._th', ['col' => 'customer_name', 'label' => 'Pelanggan'])
            <th>Sumber</th>
            @include('admin.orders._th', ['col' => 'status', 'label' => 'Status'])
            @include('admin.orders._th', ['col' => 'payment_status', 'label' => 'Pembayaran'])
            @include('admin.orders._th', ['col' => 'total', 'label' => 'Total', 'class' => 'text-right'])
            @include('admin.orders._th', ['col' => 'deadline_at', 'label' => 'Deadline'])
            @include('admin.orders._th', ['col' => 'created_at', 'label' => 'Dibuat'])
        </tr></thead>
        <tbody>
        @forelse ($orders as $o)
            <tr>
                <td><a class="font-semibold text-primary hover:underline" href="{{ route('admin.orders.show', $o) }}">{{ $o->order_no }}</a></td>
                <td><p class="font-medium">{{ $o->customer_name }}</p><p class="text-[11px] text-muted">{{ $o->customer_phone ?: '-' }}</p></td>
                <td class="text-xs">{{ $o->source_label }}</td>
                <td><x-ui.order-status :status="$o->status" /></td>
                <td><x-ui.payment-status :status="$o->payment_status" /></td>
                <td class="text-right font-semibold">{{ $o->total > 0 ? rupiah($o->total) : rupiah($o->estimated_total) }}@if ($o->total == 0)<p class="text-[10px] font-normal text-muted">estimasi</p>@endif</td>
                <td>@if ($o->deadline_at)<x-ui.deadline :indicator="$o->deadlineIndicator()" :at="$o->deadline_at" />@else<span class="text-muted">-</span>@endif</td>
                <td class="whitespace-nowrap text-xs text-muted">{{ wib($o->created_at, 'd M Y, H.i') }}</td>
            </tr>
        @empty
            <tr><td colspan="8"><x-ui.empty icon="receipt-text" title="Tidak ada pesanan" text="Ubah filter atau buat transaksi baru dari Kasir." /></td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    {{ $orders->links() }}
</div>
@endsection
