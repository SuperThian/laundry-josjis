@extends('layouts.public')
@section('title', 'Laundry Josjis')
@section('content')
{{-- Hero --}}
<section class="bg-white">
    <div class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-10 md:grid-cols-2 md:py-16">
        <div>
            <span class="badge-lime">Booking gratis, bayar setelah ditimbang</span>
            <h1 class="mt-4 text-3xl font-extrabold leading-tight text-navy md:text-4xl">Cucian beres. <span class="text-primary">Hidup lebih santai.</span></h1>
            <p class="mt-4 max-w-lg text-navy-700">Atur jadwal kedatangan dari ponsel, antar cucian ke outlet kami, lalu ambil saat sudah selesai. Harga final dihitung dari berat aktual setelah penimbangan.</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('catalog.index') }}" class="btn-primary btn-lg">Booking Sekarang</a>
                <a href="{{ route('catalog.index') }}#layanan" class="btn-outline btn-lg">Lihat Layanan</a>
            </div>
            <p class="mt-4 flex items-center gap-2 text-sm text-muted"><i data-lucide="store" class="size-4"></i>Antar & ambil langsung di outlet. Tanpa kurir.</p>
        </div>
        <div class="card card-pad bg-surface">
            <p class="section-title">Pilihan kecepatan</p>
            <ul class="mt-3 divide-y divide-line">
                @foreach ($speeds as $s)
                    <li class="flex items-center justify-between gap-3 py-3">
                        <div><p class="font-semibold">{{ $s->name }}</p><p class="text-xs text-muted">{{ $s->kind === 'same_day' ? 'Selesai di hari yang sama, ada batas jam kedatangan' : 'Selesai dalam '.($s->duration_hours >= 24 ? ($s->duration_hours / 24).' hari' : $s->duration_hours.' jam') }}</p></div>
                        <i data-lucide="{{ $s->kind === 'same_day' ? 'zap' : 'clock' }}" class="size-5 shrink-0 text-primary"></i>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>

{{-- Cara kerja --}}
<section class="mx-auto max-w-6xl px-4 py-12">
    <h2 class="page-title">Cara kerjanya</h2>
    <ol class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([['calendar-check', 'Booking', 'Pilih layanan, paket, dan jadwal datang. Gratis, tanpa pembayaran.'], ['store', 'Datang ke outlet', 'Antar cucian sesuai jadwal. Booking bisa tanpa akun.'], ['scale', 'Kami timbang & proses', 'Invoice final terbit dari berat aktual. Anda setujui, kami kerjakan.'], ['package-check', 'Ambil cucian', 'Pantau status dari tautan pelacakan, ambil dengan kode pengambilan.']] as $i => [$ic, $t, $d])
            <li class="card card-pad">
                <span class="mb-3 grid size-10 place-items-center rounded-xl bg-primary-50 text-primary"><i data-lucide="{{ $ic }}" class="size-5"></i></span>
                <p class="font-bold">{{ $i + 1 }}. {{ $t }}</p>
                <p class="mt-1 text-sm text-muted">{{ $d }}</p>
            </li>
        @endforeach
    </ol>
</section>

{{-- Layanan --}}
<section id="layanan" class="mx-auto max-w-6xl px-4 pb-12">
    <div class="flex items-end justify-between gap-3"><h2 class="page-title">Layanan kami</h2><a href="{{ route('catalog.index') }}" class="text-sm font-semibold text-primary hover:underline">Semua layanan</a></div>
    <div class="mt-5 grid gap-4 md:grid-cols-2">
        @foreach ($categories as $c)
            <a href="{{ route('catalog.index') }}#{{ $c->slug }}" class="card card-pad group transition hover:border-primary/50">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold">{{ $c->name }}</h3>
                        <p class="mt-1 text-sm text-muted">{{ $c->description }}</p>
                    </div>
                    <i data-lucide="{{ $c->slug === 'laundry-kiloan' ? 'shirt' : 'sparkles' }}" class="size-6 shrink-0 text-primary"></i>
                </div>
                <p class="mt-4 text-sm"><span class="text-muted">mulai dari</span> <span class="text-xl font-extrabold text-navy">{{ rupiah($c->from_price) }}</span><span class="text-muted">/{{ $c->unit }}</span></p>
                <p class="mt-2 text-xs text-muted">{{ $c->services->pluck('name')->take(5)->implode(', ') }}{{ $c->services->count() > 5 ? ', dan lainnya' : '' }}</p>
            </a>
        @endforeach
    </div>
</section>

{{-- Jam operasional & FAQ --}}
<section class="mx-auto grid max-w-6xl gap-6 px-4 pb-12 md:grid-cols-2">
    <div class="card card-pad">
        <h2 class="section-title flex items-center gap-2"><i data-lucide="clock" class="size-4 text-primary"></i>Jam operasional</h2>
        <dl class="mt-3 divide-y divide-line text-sm">
            @foreach ($hours as $h)<div class="flex justify-between py-2"><dt>{{ $h['label'] }}</dt><dd class="font-semibold {{ $h['closed'] ? 'text-red-600' : '' }}">{{ $h['text'] }}</dd></div>@endforeach
        </dl>
        <p class="mt-3 text-xs text-muted">Paket Kilat & Super Kilat memiliki batas jam kedatangan agar selesai di hari yang sama.</p>
    </div>
    <div class="card card-pad" x-data="{ open: 0 }">
        <h2 class="section-title flex items-center gap-2"><i data-lucide="circle-help" class="size-4 text-primary"></i>Pertanyaan umum</h2>
        <div class="mt-3 divide-y divide-line">
            @foreach ($faqs as $i => $f)
                <div class="py-2.5">
                    <button type="button" class="flex w-full items-center justify-between gap-3 text-left text-sm font-semibold" @click="open = open === {{ $i }} ? null : {{ $i }}" :aria-expanded="open === {{ $i }}">{{ $f['q'] }}<i data-lucide="chevron-down" class="size-4 shrink-0"></i></button>
                    <p x-cloak x-show="open === {{ $i }}" class="mt-2 text-sm text-muted">{{ $f['a'] }}</p>
                </div>
            @endforeach
        </div>
        <a href="{{ route('pages.contact') }}" class="mt-3 inline-block text-sm font-semibold text-primary hover:underline">Lihat semua FAQ</a>
    </div>
</section>

<section class="mx-auto max-w-6xl px-4">
    <div class="rounded-2xl bg-navy px-6 py-10 text-center text-white">
        <h2 class="text-2xl font-extrabold">Siap menyerahkan cucian?</h2>
        <p class="mx-auto mt-2 max-w-md text-sm text-white/70">Booking dulu supaya paket pilihan Anda terjamin, lalu datang sesuai jadwal.</p>
        <a href="{{ route('catalog.index') }}" class="btn-accent btn-lg mt-5">Booking Sekarang</a>
    </div>
</section>
@endsection
