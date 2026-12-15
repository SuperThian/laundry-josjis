@extends('layouts.admin')
@section('title', 'Booking')
@section('content')
<x-ui.page-header title="Booking" subtitle="Booking dari website dan WhatsApp. Booking gratis; invoice final terbit setelah cucian ditimbang.">
    <a href="{{ route('admin.pos') }}" class="btn-primary btn-sm"><i data-lucide="calculator" class="size-4"></i>Buka Kasir</a>
</x-ui.page-header>

<div class="mb-4 flex flex-wrap gap-2 text-xs">
    @foreach (['pending_confirmation' => 'Menunggu konfirmasi', 'awaiting_arrival' => 'Menunggu kedatangan', 'no_show' => 'No Show'] as $k => $l)
        <a href="{{ request()->fullUrlWithQuery(['status' => ($filters['status'] ?? null) === $k ? null : $k, 'page' => null]) }}"
           class="rounded-full border px-3 py-1.5 font-semibold {{ ($filters['status'] ?? null) === $k ? 'border-primary bg-primary text-white' : 'border-line bg-white' }}">{{ $l }} · {{ $counts[$k] ?? 0 }}</a>
    @endforeach
</div>

<form method="GET" class="card card-pad mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
    <input type="hidden" name="status" value="{{ $filters['status'] ?? '' }}">
    <x-form.field label="Cari" class="lg:col-span-2"><input class="input" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="No. order, nama, atau HP"></x-form.field>
    <x-form.field label="Kedatangan dari"><input type="date" class="input" name="from" value="{{ $filters['from'] ?? '' }}"></x-form.field>
    <x-form.field label="Sampai"><input type="date" class="input" name="to" value="{{ $filters['to'] ?? '' }}"></x-form.field>
    <label class="flex items-end gap-2 pb-2.5 text-sm"><input type="checkbox" name="today" value="1" @checked(! empty($filters['today'])) class="rounded border-line text-primary"> Hari ini saja</label>
    <div class="flex items-end gap-2"><button class="btn-primary btn-sm"><i data-lucide="search" class="size-4"></i>Terapkan</button><a href="{{ route('admin.bookings.index') }}" class="btn-ghost btn-sm">Reset</a></div>
</form>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
    <table class="tbl">
        <thead><tr>
            @include('admin.orders._th', ['col' => 'arrival_at', 'label' => 'Kedatangan'])
            @include('admin.orders._th', ['col' => 'order_no', 'label' => 'Pesanan'])
            @include('admin.orders._th', ['col' => 'customer_name', 'label' => 'Pelanggan'])
            <th>Layanan</th>
            @include('admin.orders._th', ['col' => 'estimated_total', 'label' => 'Estimasi'])
            <th>Status</th><th class="text-right">Aksi</th>
        </tr></thead>
        <tbody>
        @forelse ($bookings as $b)
            @php($limit = $b->arrival_at?->copy()->addMinutes($tolerance))
            @php($over = $limit && $limit->isPast())
            <tr>
                <td class="whitespace-nowrap">
                    <p class="font-semibold">{{ wib($b->arrival_at, 'D, d M · H.i') }}</p>
                    <p class="text-[11px] text-muted">Toleransi s.d. {{ $limit?->timezone('Asia/Jakarta')->format('H.i') }} ({{ $tolerance }} mnt)</p>
                    @if ($over)<x-ui.badge tone="red" class="mt-1">Lewat toleransi</x-ui.badge>@endif
                </td>
                <td><a href="{{ route('admin.bookings.show', $b) }}" class="font-semibold text-primary hover:underline">{{ $b->order_no }}</a><p class="text-[11px] text-muted">{{ $b->source_label }}</p></td>
                <td><p class="font-medium">{{ $b->customer_name }}</p><p class="text-[11px] text-muted">{{ $b->customer_phone ?: '-' }}</p></td>
                <td class="max-w-[220px] text-xs">@foreach ($b->items as $i){{ $i->service_name }} <span class="text-muted">({{ $i->speed_name }}, {{ qty_fmt($i->estimated_qty) }} {{ $i->unit_label }})</span>@if (! $loop->last)<br>@endif @endforeach</td>
                <td class="whitespace-nowrap font-semibold">{{ rupiah($b->estimated_total) }}</td>
                <td><x-ui.order-status :status="$b->status" /></td>
                <td>
                    <div class="flex flex-wrap justify-end gap-1.5" x-data="{ cancel(e) { const r = prompt('Alasan pembatalan booking {{ $b->order_no }}:'); if (!r) return; e.target.querySelector('[name=reason]').value = r; e.target.submit(); } }">
                        @if ($b->status === 'pending_confirmation')
                            <form method="POST" action="{{ route('admin.bookings.confirm', $b) }}">@csrf<button class="btn-outline btn-sm">Konfirmasi</button></form>
                        @endif
                        <form method="POST" action="{{ route('admin.bookings.receive', $b) }}">@csrf<button class="btn-primary btn-sm">Terima Cucian</button></form>
                        <a href="{{ route('admin.bookings.show', $b) }}" class="btn-outline btn-sm">Ubah jadwal</a>
                        @if ($b->status !== 'no_show')
                            <form method="POST" action="{{ route('admin.bookings.no-show', $b) }}" onsubmit="return confirm('Tandai {{ $b->order_no }} sebagai No Show?')">@csrf<button class="btn-ghost btn-sm">No Show</button></form>
                        @endif
                        @if ($b->status !== 'no_show')<form method="POST" action="{{ route('admin.bookings.cancel', $b) }}" @submit.prevent="cancel($event)">@csrf<input type="hidden" name="reason"><button class="btn-ghost btn-sm text-red-600">Batalkan</button></form>@endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><x-ui.empty icon="calendar-check" title="Tidak ada booking" text="Booking yang sesuai filter akan muncul di sini." /></td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    {{ $bookings->links() }}
</div>
@endsection
