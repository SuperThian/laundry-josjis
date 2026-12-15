@extends('layouts.public')
@section('title', 'Layanan')
@section('content')
<div class="mx-auto max-w-6xl px-4 py-8" x-data="{ tab: 'all' }">
    <h1 class="page-title">Layanan Laundry Josjis</h1>
    <p class="mt-1 text-sm text-muted">Pilih layanan, atur paket dan jumlah, lalu tambahkan ke keranjang. Harga di sini adalah harga dasar; total final mengikuti berat aktual.</p>

    <div class="mt-5 flex flex-wrap gap-2" role="tablist">
        <button type="button" role="tab" class="btn-sm" :class="tab === 'all' ? 'btn-primary' : 'btn-outline'" @click="tab = 'all'">Semua</button>
        @foreach ($categories as $c)
            <button type="button" role="tab" class="btn-sm" :class="tab === '{{ $c->slug }}' ? 'btn-primary' : 'btn-outline'" @click="tab = '{{ $c->slug }}'">{{ $c->name }}</button>
        @endforeach
    </div>

    @forelse ($categories as $c)
        <section id="{{ $c->slug }}" class="mt-8" x-show="tab === 'all' || tab === '{{ $c->slug }}'">
            <h2 class="section-title">{{ $c->name }}</h2>
            <p class="text-sm text-muted">{{ $c->description }}</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($c->services as $s)
                    @php($from = $s->variants->min('price'))
                    @continue($s->variants->isEmpty())
                    <a href="{{ route('catalog.show', $s) }}" class="card card-pad flex flex-col transition hover:border-primary/50">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="font-bold">{{ $s->name }}</h3>
                            <span class="badge-blue">per {{ $s->unit_label }}</span>
                        </div>
                        <p class="mt-1 line-clamp-2 flex-1 text-sm text-muted">{{ $s->description }}</p>
                        <p class="mt-4 text-sm"><span class="text-muted">mulai dari</span> <span class="text-lg font-extrabold">{{ rupiah($from) }}</span><span class="text-muted">/{{ $s->unit_label }}</span></p>
                        @if ($s->price_unit === 'kg' && $s->min_qty)<p class="mt-1 text-xs text-muted">Ditagih minimal {{ qty_fmt($s->min_qty) }} kg</p>@endif
                        <span class="btn-outline btn-sm mt-4">Pilih layanan <i data-lucide="arrow-right" class="size-3.5"></i></span>
                    </a>
                @endforeach
            </div>
        </section>
    @empty
        <x-ui.empty icon="shirt" title="Belum ada layanan aktif" text="Silakan kembali lagi nanti." />
    @endforelse
</div>
@endsection
