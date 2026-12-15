@extends('layouts.public')
@section('title', 'Laundry Josjis')
@section('content')
{{-- Hero --}}
<section class="hero-bg relative overflow-hidden">
    <span class="bubble left-[6%] top-10 size-16" aria-hidden="true"></span>
    <span class="bubble right-[8%] top-24 size-10" aria-hidden="true"></span>
    <span class="bubble bottom-32 left-[44%] size-20" aria-hidden="true"></span>
    <div class="relative mx-auto grid max-w-7xl items-center gap-8 px-4 pb-28 pt-10 lg:grid-cols-2 lg:gap-6 lg:px-8 lg:pb-36 lg:pt-16 xl:grid-cols-[5fr_3fr_4fr]">
        <div data-reveal>
            <span class="inline-flex items-center rounded-full border border-[#CBF45B]/40 bg-[#CBF45B]/15 px-4 py-1.5 text-sm font-semibold text-[#CBF45B]">Booking gratis, bayar setelah ditimbang</span>
            <h1 class="mt-5 text-4xl font-extrabold leading-tight text-white sm:text-5xl lg:text-5xl">Cucian beres.<br><span class="text-lime-grad">Hidup lebih santai.</span></h1>
            <p class="mt-5 max-w-lg text-base text-white/80 sm:text-lg">Atur jadwal kedatangan dari ponsel, antar cucian ke outlet kami, lalu ambil saat sudah selesai. Harga final dihitung dari berat aktual setelah penimbangan.</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ route('catalog.index') }}" class="btn-lime btn-lg btn-arrow">Booking Sekarang<i data-lucide="arrow-right"></i></a>
                <a href="{{ route('catalog.index') }}#layanan" class="btn-glass btn-lg">Lihat Layanan</a>
            </div>
            <p class="mt-5 flex items-center gap-2 text-sm text-white/75"><i data-lucide="store" class="size-4"></i>Antar &amp; ambil langsung di outlet. Tanpa kurir.</p>
        </div>
        <div class="order-first hidden items-center justify-center xl:order-none xl:flex" data-reveal style="--i:1"><div class="relative mx-auto aspect-[5/4] w-full max-w-md"><x-art name="handuk" eager class="art-float absolute bottom-0 left-0 w-[66%] drop-shadow-xl"/><x-art name="deterjen" eager class="art-float absolute bottom-3 right-0 w-[36%] drop-shadow-xl" style="animation-delay:-2.5s"/></div></div>
        <div class="relative" data-reveal style="--i:2">
            <div class="glass relative rounded-3xl p-5 text-white">
                <p class="text-lg font-bold">Pilihan kecepatan</p>
                <ul class="mt-3 space-y-2">
                    @foreach ($speeds as $s)
                        <li>
                            <a href="{{ route('catalog.index') }}" class="flex min-h-11 items-center gap-3 rounded-2xl bg-white/10 p-3 transition hover:bg-white/20">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white/20"><i data-lucide="{{ $s->kind === 'same_day' ? 'zap' : 'clock' }}" class="size-5"></i></span>
                                <span class="min-w-0 flex-1"><span class="block font-semibold">{{ $s->name }}</span><span class="block text-xs text-white/75">{{ $s->kind === 'same_day' ? 'Selesai di hari yang sama, ada batas jam kedatangan' : 'Selesai dalam '.($s->duration_hours >= 24 ? ($s->duration_hours / 24).' hari' : $s->duration_hours.' jam') }}</span></span>
                                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-[#CBF45B] text-[#10214B]"><i data-lucide="arrow-right" class="size-4"></i></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>

{{-- Cara kerja --}}
<section class="mx-auto max-w-7xl px-4 py-12 lg:px-8">
    <h2 class="text-2xl font-extrabold text-[#10214B] sm:text-3xl" data-reveal>Cara kerjanya</h2>
    <ol class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([['calendar-check', 'Booking', 'Pilih layanan, paket, dan jadwal datang. Gratis, tanpa pembayaran.'], ['store', 'Datang ke outlet', 'Antar cucian sesuai jadwal. Booking bisa tanpa akun.'], ['scale', 'Kami timbang & proses', 'Invoice final terbit dari berat aktual. Anda setujui, kami kerjakan.'], ['package-check', 'Ambil cucian', 'Pantau status dari tautan pelacakan, ambil dengan kode pengambilan.']] as $i => [$ic, $t, $d])
            <li class="card-soft card-lift relative rounded-3xl bg-gradient-to-br from-[#DCE8FF] to-[#E4E5FF] p-5" data-reveal style="--i:{{ $i }}">
                <span class="mb-3 grid size-12 place-items-center rounded-2xl bg-white text-[#1746D1] shadow-sm"><i data-lucide="{{ $ic }}" class="size-6"></i></span>
                <p class="font-bold text-[#10214B]">{{ $i + 1 }}. {{ $t }}</p>
                <p class="mt-1 text-sm text-[#10214B]/70">{{ $d }}</p>
                @if (! $loop->last)
                    <span class="absolute -right-5 top-1/2 z-10 hidden size-8 -translate-y-1/2 place-items-center rounded-full bg-white text-[#1746D1] shadow lg:grid" aria-hidden="true"><i data-lucide="arrow-right" class="size-4"></i></span>
                @endif
            </li>
        @endforeach
    </ol>
</section>

{{-- Layanan --}}
<section id="layanan" class="mx-auto max-w-7xl px-4 pb-12 lg:px-8">
    <div class="flex items-end justify-between gap-3" data-reveal><h2 class="text-2xl font-extrabold text-[#10214B] sm:text-3xl">Layanan kami</h2><a href="{{ route('catalog.index') }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-[#1746D1] hover:underline">Semua layanan</a></div>
    <div class="mt-6 grid gap-5 md:grid-cols-2">
        @foreach ($categories as $c)
            <a href="{{ route('catalog.index') }}#{{ $c->slug }}" class="card-lift group relative flex items-stretch gap-2 overflow-hidden rounded-3xl p-6 {{ $loop->first || $c->slug === 'laundry-kiloan' ? 'grad-blue' : 'grad-lavender' }}" data-reveal style="--i:{{ $loop->index }}">
                <div class="relative z-10 min-w-0 flex-1 {{ $loop->first || $c->slug === 'laundry-kiloan' ? 'text-[#10214B]' : 'text-[#10214B]' }}">
                    <h3 class="text-xl font-extrabold">{{ $c->name }}</h3>
                    <p class="mt-1 text-sm opacity-80">{{ $c->description }}</p>
                    <p class="mt-4 text-sm"><span class="opacity-75">mulai dari</span> <span class="text-2xl font-extrabold">{{ rupiah($c->from_price) }}</span><span class="opacity-75">/{{ $c->unit }}</span></p>
                    <ul class="mt-3 space-y-1 text-sm">
                        @foreach ($c->services->pluck('name')->take(6) as $n)
                            <li class="flex items-center gap-2"><i data-lucide="check" class="size-4 shrink-0"></i>{{ $n }}</li>
                        @endforeach
                        @if ($c->services->count() > 6)<li class="pl-6 opacity-75">dan lainnya</li>@endif
                    </ul>
                    <span class="mt-4 inline-flex min-h-11 items-center gap-1 text-sm font-semibold">Lihat layanan<i data-lucide="arrow-right" class="size-4"></i></span>
                </div>
                <div class="relative hidden w-2/5 shrink-0 self-center min-[420px]:block">
                    @if ($c->slug === 'laundry-kiloan')
                        <x-art name="towels-detergent" class="w-full transition-transform duration-300 group-hover:scale-105"/>
                    @else
                        <x-art name="jas" class="w-full transition-transform duration-300 group-hover:scale-105"/>
                    @endif
                </div>
            </a>
        @endforeach
    </div>
</section>

{{-- Jam operasional & FAQ --}}
<section class="mx-auto grid max-w-7xl items-start gap-6 px-4 pb-12 md:grid-cols-2 lg:px-8">
    <div class="glass-card rounded-3xl border border-[#DCE8FF] bg-white p-6 shadow-sm" data-reveal>
        <h2 class="flex items-center gap-2 text-lg font-extrabold text-[#10214B]"><i data-lucide="clock" class="size-5 text-[#1746D1]"></i>Jam operasional</h2>
        <dl class="mt-3 divide-y divide-[#DCE8FF] text-sm">
            @foreach ($hours as $h)<div class="flex justify-between gap-3 py-2.5"><dt>{{ $h['label'] }}</dt><dd class="font-semibold {{ $h['closed'] ? 'text-red-600' : '' }}">{{ $h['text'] }}</dd></div>@endforeach
        </dl>
        <p class="mt-3 text-xs text-[#10214B]/60">Paket Kilat &amp; Super Kilat memiliki batas jam kedatangan agar selesai di hari yang sama.</p>
    </div>
    <div class="rounded-3xl border border-[#DCE8FF] bg-white p-6 shadow-sm" x-data="{ open: 0 }" data-reveal style="--i:1">
        <h2 class="flex items-center gap-2 text-lg font-extrabold text-[#10214B]"><i data-lucide="circle-help" class="size-5 text-[#1746D1]"></i>Pertanyaan umum</h2>
        <div class="mt-3 divide-y divide-[#DCE8FF]">
            @foreach ($faqs as $i => $f)
                <div>
                    <button type="button" class="flex min-h-11 w-full items-center justify-between gap-3 py-2 text-left text-sm font-semibold" @click="open = open === {{ $i }} ? null : {{ $i }}" :aria-expanded="open === {{ $i }}">{{ $f['q'] }}<i data-lucide="chevron-down" class="size-4 shrink-0 transition-transform" :class="open === {{ $i }} ? 'rotate-180' : ''"></i></button>
                    <div class="acc-panel" :data-open="open === {{ $i }}"><div><p class="pb-3 text-sm text-[#10214B]/70">{{ $f['a'] }}</p></div></div>
                </div>
            @endforeach
        </div>
        <a href="{{ route('pages.contact') }}" class="mt-2 inline-flex min-h-11 items-center text-sm font-semibold text-[#1746D1] hover:underline">Lihat semua FAQ</a>
    </div>
</section>

{{-- CTA --}}
<section class="mx-auto max-w-7xl px-4 pb-12 lg:px-8">
    <div class="relative flex items-center gap-6 overflow-hidden rounded-3xl bg-gradient-to-br from-[#10214B] via-[#1746D1] to-[#2563EB] px-6 py-10 text-white sm:px-10" data-reveal>
        <x-art name="basket" class="hidden w-40 shrink-0 md:block lg:w-52"/>
        <div class="relative z-10 text-center md:text-left">
            <h2 class="text-2xl font-extrabold text-white sm:text-3xl">Booking dulu, cuci <span class="text-[#CBF45B]">tanpa ribet!</span></h2>
            <p class="mx-auto mt-2 max-w-md text-sm text-white/80 md:mx-0">Booking dulu supaya paket pilihan Anda terjamin, lalu datang sesuai jadwal.</p>
            <a href="{{ route('catalog.index') }}" class="btn-lime btn-lg btn-arrow mt-5">Booking Sekarang<i data-lucide="arrow-right"></i></a>
        </div>
    </div>
</section>
@endsection
