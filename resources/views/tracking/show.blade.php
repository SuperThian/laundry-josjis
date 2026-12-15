@extends('layouts.public')
@section('title', 'Pesanan '.$order->order_no)
@push('head')<meta name="robots" content="noindex, nofollow">@endpush
@section('content')
<div class="mx-auto max-w-3xl space-y-5 px-4 py-8">
    <div class="card-soft card-pad">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase text-primary">Nomor pesanan</p>
                <h1 class="break-all text-2xl font-extrabold tracking-wide text-navy">{{ $order->order_no }}</h1>
                <p class="mt-1 text-sm text-muted">{{ $name }} - {{ $phone }}</p>
                @if ($order->arrival_at)<p class="text-sm text-muted">Jadwal datang: {{ wib($order->arrival_at) }}</p>@endif
            </div>
            <div class="flex flex-col items-end gap-1.5"><x-ui.order-status :status="$order->status" />@if ($hasInvoice)<x-ui.payment-status :status="$order->payment_status" />@endif</div>
        </div>
        @if ($order->status === 'cancelled' && $order->cancel_reason)<p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">Dibatalkan: {{ $order->cancel_reason }}</p>@endif
    </div>

    @if ($awaitingApproval)
        <div class="card-soft card-pad border-primary/40 bg-primary-50/40">
            <h2 class="section-title">Invoice final menunggu persetujuan Anda</h2>
            <p class="mt-1 text-sm text-navy-700">Cucian sudah ditimbang. Total yang harus dibayar <strong>{{ rupiah($order->total) }}</strong>. Cucian mulai diproses setelah Anda menyetujui.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('tracking.approve', $order->tracking_token) }}">@csrf<button class="btn-lime min-h-11">Setujui invoice</button></form>
                <a href="{{ route('invoice.show', $order->tracking_token) }}" class="btn-outline min-h-11">Lihat invoice</a>
            </div>
        </div>
    @endif

    @if ($order->status === 'ready_for_pickup')
        <div class="card-soft card-pad flex flex-wrap items-center gap-5 bg-accent/30">
            <div class="size-28 shrink-0 rounded-lg bg-white p-2" aria-label="QR kode pengambilan">{!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(96)->margin(0)->generate($order->pickup_code) !!}</div>
            <div><h2 class="section-title">Cucian siap diambil</h2><p class="text-sm text-navy-700">Tunjukkan kode berikut di kasir.</p><p class="mt-1 text-3xl font-extrabold tracking-widest">{{ $order->pickup_code }}</p></div>
        </div>
    @endif

    @if ($payable)
        <div class="card-soft card-pad" x-data="{
            busy: false, err: '',
            async pay() {
                this.busy = true; this.err = '';
                try {
                    const r = await fetch(@js(route('tracking.pay', $order->tracking_token)), { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
                    const j = await r.json();
                    if (!r.ok) throw new Error(j.message || 'Gagal memulai pembayaran.');
                    if (!window.snap) throw new Error('Layanan pembayaran belum termuat. Muat ulang halaman.');
                    window.snap.pay(j.token, { onSuccess: () => location.reload(), onPending: () => location.reload(), onError: () => { this.err = 'Pembayaran gagal. Coba lagi.' }, onClose: () => { this.busy = false } });
                } catch (e) { this.err = e.message; this.busy = false; }
            } }">
            <h2 class="section-title">Pembayaran</h2>
            <p class="mt-1 text-sm text-muted">Sisa tagihan <strong class="text-navy">{{ rupiah($order->balance) }}</strong>. @if ($order->payment_term === 'on_pickup')Anda memilih bayar saat pengambilan, tetapi tetap dapat membayar lebih awal.@endif</p>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-line p-4">
                    <p class="font-semibold">Bayar online</p>
                    @if ($midtrans)
                        <p class="text-xs text-muted">QRIS, transfer bank, e-wallet via Midtrans (mode Sandbox, bukan uang sungguhan).</p>
                        <button type="button" class="btn-lime mt-3 min-h-11 w-full" :disabled="busy" @click="pay()"><span x-text="busy ? 'Memproses...' : 'Bayar sekarang'"></span></button>
                        <p class="mt-2 text-xs text-red-600" x-show="err" x-text="err" x-cloak></p>
                    @else
                        <p class="mt-1 text-sm text-muted">Pembayaran online belum tersedia.</p>
                    @endif
                </div>
                <div class="rounded-xl border border-line p-4">
                    <p class="font-semibold">Bayar di outlet</p>
                    <p class="text-xs text-muted">Tunai atau transfer manual dapat dibayarkan ke kasir. Pembayaran dicatat oleh kasir.</p>
                </div>
            </div>
        </div>
        @if ($midtrans)@push('scripts')<script src="{{ config('services.midtrans.snap_js') }}" data-client-key="{{ config('services.midtrans.client_key') }}"></script>@endpush @endif
    @elseif ($hasInvoice && $order->payment_status === 'paid')
        <div class="card-soft card-pad flex items-center gap-3 text-sm"><i data-lucide="circle-check" class="size-5 text-emerald-600"></i>Pembayaran {{ rupiah($order->paid_total) }} sudah diterima. Terima kasih.</div>
    @endif

    <div class="card-soft card-pad">
        <div class="mb-3 flex items-center justify-between"><h2 class="section-title">Rincian layanan</h2>@if ($order->status !== 'cancelled')<a href="{{ route('invoice.show', $order->tracking_token) }}" class="text-sm font-semibold text-primary hover:underline">{{ $hasInvoice ? 'Invoice' : 'Estimasi' }} (cetak)</a>@endif</div>
        @include('tracking.partials.items')
    </div>

    <div class="card-soft card-pad">
        <h2 class="section-title text-navy">Riwayat status</h2>
        <ol class="mt-3 space-y-0">
            @foreach ($timeline as $h)
                <li class="relative flex gap-3 pb-4 last:pb-0">
                    <span class="mt-1 size-2.5 shrink-0 rounded-full {{ $loop->last ? 'bg-primary ring-4 ring-primary/20' : 'bg-slate-300' }}"></span>
                    <div class="text-sm"><p class="font-semibold">{{ \App\Models\Order::STATUS_LABELS[$h->to_status] ?? $h->to_status }}</p><p class="text-xs text-muted">{{ wib($h->created_at) }}</p></div>
                </li>
            @endforeach
        </ol>
    </div>

    @if ($canCancel)
        <div class="card-soft card-pad" x-data="{ open: {{ $errors->has('reason') ? 'true' : 'false' }} }">
            <button type="button" class="min-h-11 text-sm font-semibold text-red-600" @click="open = !open">Batalkan pesanan</button>
            <form x-cloak x-show="open" method="POST" action="{{ route('tracking.cancel', $order->tracking_token) }}" class="mt-3 space-y-3" onsubmit="return confirm('Batalkan pesanan ini?')">
                @csrf
                <x-form.field label="Alasan pembatalan" name="reason"><input id="reason" name="reason" class="input" maxlength="255" required></x-form.field>
                <button class="btn-danger btn-sm min-h-11">Ya, batalkan</button>
            </form>
        </div>
    @endif

    <div class="card-soft card-pad" x-data="{ open: {{ $errors->hasAny(['subject', 'message', 'type']) ? 'true' : 'false' }} }">
        <button type="button" class="min-h-11 text-left text-sm font-semibold text-primary" @click="open = !open">Ada kendala? Ajukan komplain{{ $canRequestCancel ? ' / permintaan pembatalan' : '' }}</button>
        <form x-cloak x-show="open" method="POST" action="{{ route('tracking.complaint', $order->tracking_token) }}" class="mt-3 space-y-3">
            @csrf
            @if ($canRequestCancel)
                <div class="flex gap-4 text-sm"><label class="flex items-center gap-2"><input type="radio" name="type" value="complaint" checked>Komplain</label><label class="flex items-center gap-2"><input type="radio" name="type" value="cancellation_request">Minta pembatalan</label></div>
            @else
                <input type="hidden" name="type" value="complaint">
            @endif
            <x-form.field label="Subjek" name="subject"><input id="subject" name="subject" class="input" maxlength="150" value="{{ old('subject') }}" required></x-form.field>
            <x-form.field label="Pesan" name="message"><textarea id="message" name="message" rows="3" class="input" maxlength="2000" required>{{ old('message') }}</textarea></x-form.field>
            <x-turnstile />
            <button class="btn-primary btn-sm min-h-11">Kirim</button>
        </form>
    </div>
</div>
@endsection
