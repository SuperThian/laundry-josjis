@extends('layouts.public')
@section('title', 'Pesanan saya')
@section('content')
<div class="mx-auto max-w-3xl px-4 lg:px-8 py-8">
    <h1 class="page-title mb-4">Akun saya</h1>
    @include('account._nav')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex items-center gap-2">
            <label class="sr-only" for="status">Filter status</label>
            <select id="status" name="status" class="input w-auto min-h-11" onchange="this.form.submit()">
                <option value="">Semua status</option>
                @foreach (\App\Models\Order::STATUS_LABELS as $k => $l)<option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>@endforeach
            </select>
        </form>
        <a href="{{ route('catalog.index') }}" class="btn-primary btn-sm min-h-11">Booking baru</a>
    </div>
    <div class="space-y-3">
        @forelse ($orders as $o)
            <a href="{{ route('account.orders.show', $o->tracking_token) }}" class="card-soft card-lift p-5 flex flex-wrap items-center justify-between gap-3 transition hover:border-primary/50">
                <div><p class="font-bold">{{ $o->order_no }}</p><p class="text-xs text-muted">{{ wib($o->created_at, 'd M Y') }} - {{ rupiah($o->total ?: $o->estimated_total) }}{{ $o->total ? '' : ' (estimasi)' }}</p></div>
                <div class="flex items-center gap-2"><x-ui.order-status :status="$o->status" /><i data-lucide="chevron-right" class="size-4 text-muted"></i></div>
            </a>
        @empty
            <div class="card-soft"><x-ui.empty icon="receipt" title="Belum ada pesanan" text="Pesanan yang Anda buat saat masuk ke akun akan muncul di sini." /></div>
        @endforelse
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>

    <form method="POST" action="{{ route('account.claim') }}" class="card-soft p-5 sm:p-6 mt-8 space-y-3">
        @csrf
        <h2 class="section-title">Tautkan pesanan tamu</h2>
        <p class="text-xs text-muted">Pernah booking tanpa login? Masukkan nomor pesanan dan kode pengambilan untuk menautkannya ke akun ini.</p>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-form.field label="Nomor pesanan" name="order_no"><input id="claim_no" name="order_no" class="input uppercase" required></x-form.field>
            <x-form.field label="Kode pengambilan" name="pickup_code"><input id="claim_code" name="pickup_code" class="input uppercase" maxlength="10" required></x-form.field>
        </div>
        <button class="btn-outline btn-sm min-h-11">Tautkan</button>
    </form>
</div>
@endsection
