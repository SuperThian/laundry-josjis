@extends('layouts.public')
@section('title', 'Checkout')
@section('content')
<div class="mx-auto max-w-6xl px-4 py-8">
    <div class="rounded-3xl bg-gradient-to-r from-[#1746D1] to-[#2563EB] px-5 py-5 text-white sm:px-8"><h1 class="text-2xl font-extrabold text-white sm:text-3xl">Checkout booking</h1><p class="mt-1 text-sm text-white/85">Booking gratis. Anda belum membayar apa pun sekarang.</p></div>
    <form method="POST" action="{{ route('checkout.store') }}" class="mt-5 grid gap-6 lg:grid-cols-[1fr_340px]" x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">
        <div class="space-y-5">
            <section class="card-soft card-pad space-y-4">
                <h2 class="section-title">Data pemesan</h2>
                @guest<p class="text-xs text-muted">Booking tanpa akun. Simpan tautan pelacakan yang kami berikan setelah ini. <a class="font-semibold text-primary" href="{{ route('login') }}">Masuk</a> bila sudah punya akun.</p>@endguest
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.field label="Nama" name="name" :required="true"><input id="name" name="name" class="input" value="{{ $prefill['name'] }}" autocomplete="name" required></x-form.field>
                    <x-form.field label="No. HP / WhatsApp" name="phone" :required="true"><input id="phone" name="phone" type="tel" class="input" value="{{ $prefill['phone'] }}" autocomplete="tel" required></x-form.field>
                </div>
                <x-form.field label="Email (opsional)" name="email" hint="Untuk menerima notifikasi status pesanan."><input id="email" name="email" type="email" class="input" value="{{ $prefill['email'] }}" autocomplete="email"></x-form.field>
            </section>
            <section class="card-soft card-pad">
                <h2 class="section-title mb-3">Jadwal kedatangan ke outlet</h2>
                @include('booking._arrival')
                <x-form.field class="mt-4" label="Catatan (opsional)" name="notes"><textarea id="notes" name="notes" rows="2" maxlength="500" class="input" placeholder="Contoh: ada pakaian luntur, mohon dipisah">{{ old('notes') }}</textarea></x-form.field>
            </section>
            <section class="card-soft card-pad">
                <h2 class="section-title mb-3">Rencana pembayaran</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="choice min-h-11 flex-col"><input type="radio" class="sr-only" name="payment_term" value="now" @checked(old('payment_term', 'now') === 'now')><span class="font-bold">Bayar setelah ditimbang</span><span class="text-xs text-muted">Online (Midtrans Sandbox), tunai, atau transfer saat invoice final terbit.</span></label>
                    <label class="choice min-h-11 flex-col"><input type="radio" class="sr-only" name="payment_term" value="on_pickup" @checked(old('payment_term') === 'on_pickup')><span class="font-bold">Bayar saat pengambilan</span><span class="text-xs text-muted">Bayar di outlet ketika Anda mengambil cucian.</span></label>
                </div>
            </section>
            <x-turnstile />
        </div>
        <aside class="lg:sticky lg:top-20 lg:self-start">
            <div class="card-soft card-pad space-y-3">
                <h2 class="section-title">Ringkasan</h2>
                <ul class="space-y-2 text-sm">
                    @foreach ($items as $it)
                        <li class="flex justify-between gap-3"><span>{{ $it['snapshot']['service_name'] }} <span class="text-muted">({{ $it['snapshot']['speed_name'] }}, {{ qty_fmt($it['estimated_qty']) }} {{ $it['snapshot']['price_unit'] }})</span></span><span class="font-semibold">{{ rupiah($it['priced']['line_total'] + $it['priced']['addons_total']) }}</span></li>
                    @endforeach
                </ul>
                <div class="flex justify-between border-t border-line pt-3 text-lg font-extrabold text-navy"><span>Estimasi total</span><span>{{ rupiah($totals['total']) }}</span></div>
                <p class="text-xs text-muted">Estimasi. Harga final mengikuti berat aktual (minimal 5 kg per layanan kiloan).</p>
                <button class="btn-lime btn-lg min-h-11 w-full" :disabled="busy"><span x-show="!busy">Konfirmasi booking</span><span x-show="busy" x-cloak>Memproses...</span></button>
                <a href="{{ route('cart.index') }}" class="btn-ghost btn-sm min-h-11 w-full">Kembali ke keranjang</a>
            </div>
        </aside>
    </form>
</div>
@endsection
