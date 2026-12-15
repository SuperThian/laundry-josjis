@extends('layouts.public')
@section('title', 'Booking berhasil')
@section('content')
<div class="mx-auto max-w-3xl px-4 py-8">
    <div class="card-soft card-pad text-center">
        <span class="mx-auto grid size-12 place-items-center rounded-full bg-emerald-50 text-emerald-600"><i data-lucide="circle-check" class="size-6"></i></span>
        <h1 class="mt-3 text-2xl font-extrabold text-navy">Booking berhasil</h1>
        <p class="mt-1 text-sm text-muted">{{ $order->status === 'pending_confirmation' ? 'Booking Anda menunggu konfirmasi dari outlet.' : 'Booking Anda sudah dikonfirmasi.' }}@if ($order->customer_email) Rincian dikirim ke {{ \App\Http\Controllers\Site\Mask::email($order->customer_email) }}.@endif</p>
        <div class="mt-5 grid gap-3 sm:grid-cols-2">
            <div class="rounded-xl bg-surface p-4"><p class="text-xs text-muted">Nomor booking</p><p class="break-all text-xl font-extrabold tracking-wide text-navy">{{ $order->order_no }}</p></div>
            <div class="rounded-xl bg-accent/40 p-4"><p class="text-xs text-navy-700">Kode pengambilan</p><p class="text-xl font-extrabold tracking-widest">{{ $order->pickup_code }}</p></div>
        </div>
        <p class="mt-2 text-xs text-muted">Simpan kode ini. Anda akan memerlukannya untuk melacak dan mengambil cucian.</p>
    </div>

    <div class="mt-5 grid gap-5 md:grid-cols-[1fr_200px]">
        <div class="card-soft card-pad space-y-4" x-data="{ copied: false, url: @js($trackUrl) }">
            <h2 class="section-title">Tautan pelacakan</h2>
            <div class="flex gap-2">
                <input readonly class="input min-h-11" :value="url" @focus="$el.select()" aria-label="Tautan pelacakan">
                <button type="button" class="btn-outline min-h-11 shrink-0" @click="navigator.clipboard.writeText(url).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"><i data-lucide="copy" class="size-4"></i><span x-text="copied ? 'Tersalin' : 'Salin'"></span></button>
            </div>
            <a href="{{ $trackUrl }}" class="btn-lime min-h-11">Buka halaman pelacakan</a>
            <h2 class="section-title pt-2">Langkah berikutnya</h2>
            <ol class="list-decimal space-y-1.5 pl-5 text-sm text-navy-700">
                <li>Datang ke outlet pada <strong>{{ wib($order->arrival_at, 'd M Y, H.i') }}</strong>.</li>
                <li>Kami menimbang cucian, lalu menerbitkan invoice final. Anda dapat menyetujuinya dari halaman pelacakan.</li>
                <li>Pantau progres dan ambil cucian dengan kode pengambilan di atas.</li>
            </ol>
            <p class="rounded-lg bg-primary-50 px-3 py-2 text-xs text-primary-700">Estimasi {{ rupiah($order->estimated_total) }} (belum final, mengikuti berat aktual).</p>
        </div>
        <div class="card-soft card-pad flex flex-col items-center text-center">
            <div class="size-40" aria-label="QR code tautan pelacakan">{!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(160)->margin(0)->generate($trackUrl) !!}</div>
            <p class="mt-2 text-xs text-muted">Pindai untuk membuka halaman pelacakan</p>
        </div>
    </div>
</div>
@endsection
