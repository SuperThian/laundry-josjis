@extends('layouts.admin')
@section('title', 'Booking '.$order->order_no)
@section('content')
@php($limit = $order->arrival_at?->copy()->addMinutes($tolerance))
<x-ui.page-header :title="'Booking '.$order->order_no" :subtitle="$order->customer_name.' · '.($order->customer_phone ?: 'tanpa nomor HP')">
    <a href="{{ route('admin.bookings.index') }}" class="btn-outline btn-sm"><i data-lucide="arrow-left" class="size-4"></i>Daftar booking</a>
    <a href="{{ route('admin.orders.show', $order) }}" class="btn-outline btn-sm">Detail pesanan</a>
</x-ui.page-header>

<div class="grid gap-4 lg:grid-cols-3">
    <div class="space-y-4 lg:col-span-2">
        <div class="card card-pad">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div><p class="text-xs text-muted">Jadwal kedatangan</p><p class="text-lg font-bold">{{ wib($order->arrival_at, 'l, d M Y · H.i') }}</p>
                    <p class="text-xs text-muted">Toleransi {{ $tolerance }} menit (s.d. {{ $limit?->timezone('Asia/Jakarta')->format('H.i') }} WIB)</p></div>
                <div class="flex items-center gap-2"><x-ui.order-status :status="$order->status" />@if ($editable && $limit && $limit->isPast())<x-ui.badge tone="red">Lewat toleransi</x-ui.badge>@endif</div>
            </div>
            <table class="tbl mt-4"><thead><tr><th>Layanan</th><th>Paket</th><th class="text-right">Estimasi</th><th class="text-right">Harga</th></tr></thead><tbody>
                @foreach ($order->items as $it)
                    <tr><td>{{ $it->service_name }}@foreach ($it->addons as $a)<p class="text-[11px] text-muted">+ {{ $a->name }}</p>@endforeach</td><td>{{ $it->speed_name }}</td>
                        <td class="text-right">{{ qty_fmt($it->estimated_qty) }} {{ $it->unit_label }}</td><td class="text-right">{{ rupiah($it->total) }}</td></tr>
                @endforeach
                <tr><td colspan="3" class="text-right font-semibold">Estimasi total (final setelah ditimbang)</td><td class="text-right font-bold">{{ rupiah($order->estimated_total) }}</td></tr>
            </tbody></table>
        </div>

        @if ($editable)
        <div class="card card-pad">
            <h2 class="section-title mb-1">Ubah paket</h2>
            <p class="mb-3 text-xs text-muted">Gunakan bila paket same-day tidak lagi dapat selesai hari ini. Hanya paket dari layanan yang sama dan yang tersedia ditampilkan aktif.</p>
            <div class="space-y-2">@include('admin.orders._variant', ['route' => 'admin.bookings.variant'])</div>
        </div>
        @endif
    </div>

    <div class="space-y-4">
        @if ($editable)
        <div class="card card-pad">
            <h2 class="section-title mb-3">Tindakan</h2>
            <div class="flex flex-col gap-2">
                @if ($order->status === 'pending_confirmation')
                    <form method="POST" action="{{ route('admin.bookings.confirm', $order) }}">@csrf<button class="btn-outline w-full">Konfirmasi booking</button></form>
                @endif
                <form method="POST" action="{{ route('admin.bookings.receive', $order) }}">@csrf<button class="btn-primary w-full">Terima Cucian</button></form>
                @if ($order->status !== 'no_show')
                    <form method="POST" action="{{ route('admin.bookings.no-show', $order) }}" onsubmit="return confirm('Tandai sebagai No Show?')">@csrf<button class="btn-outline w-full">Tandai No Show</button></form>
                @endif
                @if ($order->status !== 'no_show')<form method="POST" action="{{ route('admin.bookings.cancel', $order) }}" x-data @submit.prevent="const r = prompt('Alasan pembatalan:'); if (!r) return; $el.querySelector('[name=reason]').value = r; $el.submit()">@csrf<input type="hidden" name="reason"><button class="btn-ghost w-full text-red-600">Batalkan booking</button></form>@endif
            </div>
        </div>

        <div class="card card-pad" x-data="{ date: '{{ ($order->arrival_at ?? now())->format('Y-m-d') }}', slots: [], slot: '', closed: false, loading: false,
            async load() { this.loading = true; this.slot = ''; const r = await fetch('{{ route('admin.bookings.slots') }}?date=' + this.date, { headers: { Accept: 'application/json' } }); if (r.ok) { const j = await r.json(); this.slots = j.slots; this.closed = j.closed; } this.loading = false; } }" x-init="load()">
            <h2 class="section-title mb-3">Ubah jadwal</h2>
            <form method="POST" action="{{ route('admin.bookings.reschedule', $order) }}" class="space-y-3">
                @csrf
                <x-form.field label="Tanggal" name="date"><input type="date" name="date" class="input" x-model="date" @change="load()" min="{{ today()->format('Y-m-d') }}" required></x-form.field>
                <div>
                    <p class="label">Jam kedatangan</p>
                    <p x-show="closed" class="text-xs text-red-600">Outlet tutup pada tanggal ini.</p>
                    <p x-show="loading" class="text-xs text-muted">Memuat slot...</p>
                    <div class="grid grid-cols-4 gap-1.5"><template x-for="s in slots" :key="s"><button type="button" @click="slot = s" class="rounded-lg border px-2 py-1.5 text-xs font-semibold" :class="slot === s ? 'border-primary bg-primary text-white' : 'border-line bg-white hover:border-primary'" x-text="s.replace(':', '.')"></button></template></div>
                    <input type="hidden" name="slot" :value="slot">
                    @error('slot')<p class="error">{{ $message }}</p>@enderror
                </div>
                <button class="btn-primary w-full" :disabled="!slot">Simpan jadwal</button>
            </form>
        </div>
        @endif

        <div class="card card-pad">
            <h2 class="section-title mb-3">Riwayat</h2>
            <ul class="space-y-2 text-xs">@foreach ($order->histories as $h)<li><span class="font-semibold">{{ \App\Models\Order::STATUS_LABELS[$h->to_status] ?? $h->to_status }}</span> · {{ wib($h->created_at, 'd M, H.i') }}@if ($h->note)<br><span class="text-muted">{{ $h->note }}</span>@endif</li>@endforeach</ul>
        </div>
    </div>
</div>
@endsection
