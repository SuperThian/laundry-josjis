@extends('layouts.public')
@section('title', 'Layanan')
@section('content')
<div x-data="{ tab: 'all' }">
    <header class="hero-bg relative overflow-hidden">
        <span class="bubble size-24 -left-8 top-10 opacity-60" aria-hidden="true"></span>
        <span class="bubble size-14 left-1/3 bottom-16 opacity-50" aria-hidden="true"></span>
        <div class="container relative mx-auto max-w-7xl px-4 pb-24 pt-10 lg:px-8 lg:pb-28 lg:pt-14">
            <div class="grid items-center gap-6 lg:grid-cols-[1.3fr_1fr]">
                <div>
                    <h1 class="text-3xl font-extrabold leading-tight text-white sm:text-4xl lg:text-5xl">Layanan <span class="text-lime-grad">Laundry Josjis</span></h1>
                    <p class="mt-3 max-w-xl text-sm text-white/85 sm:text-base">Pilih layanan, atur paket dan jumlah, lalu tambahkan ke keranjang. Harga di sini adalah harga dasar; total final mengikuti berat aktual.</p>
                    <div class="seg mt-6 max-w-full overflow-x-auto" role="tablist" aria-label="Kategori layanan">
                        <button type="button" role="tab" class="seg-btn min-h-11" :aria-selected="tab === 'all'" @click="tab = 'all'">Semua</button>
                        @foreach ($categories as $c)
                            <button type="button" role="tab" class="seg-btn min-h-11" :aria-selected="tab === '{{ $c->slug }}'" @click="tab = '{{ $c->slug }}'">{{ $c->name }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="ml-auto hidden w-full max-w-xs lg:block"><div class="relative mx-auto aspect-[5/4] w-full max-w-sm"><x-art name="handuk" class="art-float absolute bottom-0 left-0 w-[66%] drop-shadow-xl"/><x-art name="deterjen" class="art-float absolute bottom-3 right-0 w-[36%] drop-shadow-xl" style="animation-delay:-2.5s"/></div></div>
            </div>
        </div>
    </header>

    <div class="container mx-auto max-w-7xl px-4 pb-12 lg:px-8">
    @forelse ($categories as $c)
        @php($lav = $c->slug === 'premium-garment-care')
        <section id="{{ $c->slug }}" class="mt-8 scroll-mt-24" x-show="tab === 'all' || tab === '{{ $c->slug }}'"
                 x-transition:enter="transition duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
            <div class="flex items-center gap-3">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary text-white"><i data-lucide="{{ $lav ? 'shirt' : 'washing-machine' }}" class="size-5"></i></span>
                <div>
                    <h2 class="section-title">{{ $c->name }}</h2>
                    <p class="text-sm text-muted">{{ $c->description }}</p>
                </div>
            </div>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($c->services as $s)
                    @php($from = $s->variants->min('price'))
                    @continue($s->variants->isEmpty())
                    <a href="{{ route('catalog.show', $s) }}" data-reveal style="--i:{{ $loop->index }}" class="group card-lift {{ $lav ? 'grad-lavender' : 'grad-blue' }} relative flex min-h-44 overflow-hidden rounded-2xl p-5">
                        <div class="relative z-10 flex w-3/5 flex-col">
                            <h3 class="font-bold">{{ $s->name }}</h3>
                            <span class="badge-blue mt-1 self-start">per {{ $s->unit_label }}</span>
                            <p class="mt-2 line-clamp-2 flex-1 text-sm text-muted">{{ $s->description }}</p>
                            <p class="mt-3 text-sm"><span class="text-muted">mulai dari</span> <span class="text-lg font-extrabold">{{ rupiah($from) }}</span><span class="text-muted">/{{ $s->unit_label }}</span></p>
                            @if ($s->price_unit === 'kg' && $s->min_qty)<p class="mt-1 text-xs text-muted">Ditagih minimal {{ qty_fmt($s->min_qty) }} kg</p>@endif
                            <span class="btn-lime btn-sm btn-arrow mt-3 self-start">Pilih layanan <i data-lucide="arrow-right" class="size-3.5"></i></span>
                        </div>
                        <x-service-art :service="$s" class="pointer-events-none absolute bottom-3 right-3 h-[80%] w-auto max-w-[42%] origin-bottom transition duration-300 group-hover:-translate-y-1 group-hover:scale-105" />
                    </a>
                @endforeach
            </div>
        </section>
    @empty
        <x-ui.empty icon="shirt" title="Belum ada layanan aktif" text="Silakan kembali lagi nanti." />
    @endforelse
    </div>
</div>
@endsection
