@extends('layouts.admin')
@section('title', 'Siap Diambil')
@section('content')
<x-ui.page-header title="Siap Diambil" subtitle="Serah terima dengan kode pengambilan. Orang lain boleh mengambil dengan kode yang valid." />

<form method="GET" class="card card-pad mb-4 flex flex-wrap items-end gap-3">
    <div class="min-w-[240px] flex-1"><label class="label">Cari / scan</label><input class="input" name="q" value="{{ $term }}" placeholder="No. pesanan, nama, HP, kode pengambilan, atau hasil scan QR" autofocus></div>
    <button class="btn-primary"><i data-lucide="search" class="size-4"></i>Cari</button>
    @if ($term !== '')<a href="{{ route('admin.pickup.index') }}" class="btn-ghost">Reset</a>@endif
</form>

<div class="space-y-3">
@forelse ($orders as $o)
    <div class="card card-pad" x-data="{ open: {{ $errors->any() && old('_order') == $o->id ? 'true' : ($orders->count() === 1 && $term !== '' ? 'true' : 'false') }}, verify: {{ old('_order') == $o->id && old('identity_verified') ? 'true' : 'false' }} }">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('admin.orders.show', $o) }}" class="font-bold text-primary hover:underline">{{ $o->order_no }}</a>
                <p class="text-sm">{{ $o->customer_name }} <span class="text-muted">· {{ $o->customer_phone ?: 'tanpa HP' }}</span></p>
                <p class="text-xs text-muted">Siap sejak {{ wib($o->ready_at, 'd M, H.i') }} · {{ $o->items->pluck('service_name')->join(', ') }}</p>
            </div>
            <div class="flex items-center gap-3">
                <div class="text-right"><x-ui.payment-status :status="$o->payment_status" /><p class="mt-1 text-sm font-bold {{ $o->balance > 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $o->balance > 0 ? 'Sisa '.rupiah($o->balance) : 'Lunas' }}</p></div>
                <button type="button" class="btn-primary btn-sm" @click="open = !open">Serahkan</button>
            </div>
        </div>

        <div x-show="open" x-cloak class="mt-4 grid gap-4 border-t border-line pt-4 lg:grid-cols-2">
            @if ($o->balance > 0)
                <div>
                    <p class="mb-2 text-sm font-bold">1. Pelunasan {{ $o->payment_term === 'on_pickup' ? '(bayar saat pengambilan)' : '' }}</p>
                    @can('payments.record')
                    <form method="POST" action="{{ route('admin.orders.pay', $o) }}" class="space-y-2" x-data="{ m: 'cash', amount: {{ $o->balance }}, tendered: '' }">@csrf
                        <select name="method" class="input" x-model="m"><option value="cash">Tunai</option><option value="transfer">Transfer</option></select>
                        <input class="input" type="number" name="amount" x-model.number="amount" min="1" max="{{ $o->balance }}" required>
                        <template x-if="m === 'cash'"><div><input class="input" type="number" name="tendered" x-model.number="tendered" placeholder="Uang diterima">
                            <p class="mt-1 text-xs" x-show="tendered > amount">Kembalian: <b x-text="rupiah(tendered - amount)"></b></p>
                            @unless ($shift)<p class="mt-1 rounded-lg bg-amber-50 p-2 text-xs text-amber-800">Belum ada shift terbuka. <a class="font-bold underline" href="{{ route('admin.shifts.index') }}">Buka shift</a>.</p>@endunless</div></template>
                        <template x-if="m === 'transfer'"><input class="input" name="reference" placeholder="Referensi / bukti transfer" required></template>
                        <button class="btn-outline w-full">Catat pembayaran</button>
                    </form>
                    @else<p class="text-xs text-muted">Anda tidak memiliki izin mencatat pembayaran. Minta kasir/Admin berwenang melunasi tagihan.</p>@endcan
                </div>
            @endif
            <form method="POST" action="{{ route('admin.pickup.handover', $o) }}" class="space-y-2">@csrf
                <input type="hidden" name="_order" value="{{ $o->id }}">
                <p class="text-sm font-bold">{{ $o->balance > 0 ? '2. ' : '' }}Serah terima</p>
                <div x-show="!verify"><label class="label">Kode pengambilan</label><input class="input font-mono uppercase tracking-widest" name="pickup_code" value="{{ old('_order') == $o->id ? old('pickup_code') : '' }}" maxlength="20" autocomplete="off" :required="!verify"></div>
                <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="identity_verified" value="1" x-model="verify" class="rounded border-line text-primary">Nota hilang / kode tidak ada: verifikasi identitas pengambil</label>
                <div x-show="verify" x-cloak><label class="label">Catatan verifikasi (wajib)</label><input class="input" name="note" placeholder="mis. KTP a.n. ... diperiksa" value="{{ old('_order') == $o->id ? old('note') : '' }}" :required="verify"></div>
                <div><label class="label">Nama penerima</label><input class="input" name="receiver_name" placeholder="{{ $o->customer_name }}" value="{{ old('_order') == $o->id ? old('receiver_name') : '' }}"><p class="hint">Kosongkan bila pelanggan sendiri yang mengambil.</p></div>
                <button class="btn-primary w-full" onclick="return confirm('Serahkan cucian {{ $o->order_no }}?')">Selesai, serahkan cucian</button>
            </form>
        </div>
    </div>
@empty
    <div class="card"><x-ui.empty icon="package-check" title="{{ $term !== '' ? 'Tidak ditemukan' : 'Belum ada cucian siap diambil' }}" text="{{ $term !== '' ? 'Tidak ada pesanan siap diambil yang cocok dengan pencarian.' : 'Pesanan yang seluruh itemnya selesai akan muncul di sini.' }}" /></div>
@endforelse
</div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
