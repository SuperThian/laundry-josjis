@extends('layouts.public')
@section('title', $service->name)
@section('description', $service->description)
@section('content')
<div class="container mx-auto max-w-7xl px-4 py-6 lg:px-8" x-data="configurator(@js($config))">
    <nav class="mb-4 text-xs text-muted"><a href="{{ route('catalog.index') }}" class="hover:text-primary">Layanan</a> / {{ $service->category->name }} / <span class="text-navy">{{ $service->name }}</span></nav>

    <form method="POST" action="{{ route('cart.add') }}" class="grid gap-6 lg:grid-cols-[1fr_340px]" @submit="if (!canSubmit) { $event.preventDefault() } else { submitting = true }">
        @csrf
        <input type="hidden" name="variant_id" :value="variantId">
        <input type="hidden" name="qty" :value="qty">
        <input type="hidden" name="arrival_date" :value="date" :disabled="!date || !time">
        <input type="hidden" name="arrival_time" :value="time" :disabled="!date || !time">
        <template x-for="a in selectedAddons" :key="a.addon.id"><input type="hidden" :name="`addons[${a.addon.id}]`" :value="a.addon.unit === 'pcs' ? a.qty : 1"></template>

        <div class="space-y-5">
            <div class="grad-blue relative flex items-center justify-between gap-4 overflow-hidden rounded-2xl p-5">
                <div class="relative z-10">
                    <h1 class="page-title">{{ $service->name }}</h1>
                    <p class="mt-1 text-sm text-muted">{{ $service->description }}</p>
                    <x-ui.flash />
                </div>
                <x-service-art :service="$service" class="pointer-events-none hidden w-28 shrink-0 sm:block" />
            </div>

            @if ($siblings->isNotEmpty())
                <section class="card-soft card-pad">
                    <h2 class="section-title">1. Jenis pengerjaan</h2>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <span class="btn-primary btn-sm">{{ $service->name }}</span>
                        @foreach ($siblings as $s)<a href="{{ route('catalog.show', $s) }}" class="btn-outline btn-sm">{{ $s->name }}</a>@endforeach
                    </div>
                </section>
            @endif

            <section class="card-soft card-pad">
                <h2 class="section-title">{{ $siblings->isNotEmpty() ? '2' : '1' }}. Kecepatan</h2>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <template x-for="v in cfg.variants" :key="v.id">
                        <label class="choice min-h-11 flex-col transition duration-200" :class="!isAvailable(v) && 'opacity-60'">
                            <input type="radio" class="sr-only" name="speed_pick" :value="v.id" :checked="variantId === v.id" :disabled="!isAvailable(v)" @change="variantId = v.id">
                            <span class="flex items-start justify-between gap-2">
                                <span class="font-bold" x-text="v.name"></span>
                                <span class="text-lg font-extrabold text-primary" x-text="fmt(v.price) + '/{{ $service->unit_label }}'"></span>
                            </span>
                            <span class="mt-1 text-xs text-muted" x-text="v.description"></span>
                            <span class="mt-2 flex items-start gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1.5 text-xs font-medium text-amber-800" x-show="reason(v)" x-cloak><i data-lucide="circle-alert" class="mt-0.5 size-3.5 shrink-0"></i><span x-text="reason(v)"></span></span>
                        </label>
                    </template>
                </div>
            </section>

            <section class="card-soft card-pad">
                <h2 class="section-title">{{ $siblings->isNotEmpty() ? '3' : '2' }}. {{ $service->price_unit === 'kg' ? 'Perkiraan berat' : 'Jumlah' }}</h2>
                <div class="mt-3 flex items-center gap-3">
                    <button type="button" class="btn-outline size-10 !p-0" @click="dec()" aria-label="Kurangi"><i data-lucide="minus" class="size-4"></i></button>
                    <input type="text" inputmode="decimal" class="input w-24 text-center text-base font-bold" x-model="qty" @change="normalize()" aria-label="Jumlah">
                    <button type="button" class="btn-outline size-10 !p-0" @click="inc()" aria-label="Tambah"><i data-lucide="plus" class="size-4"></i></button>
                    <span class="text-sm font-semibold text-muted">{{ $service->unit_label }}</span>
                </div>
                @if ($service->price_unit === 'kg')
                    <p class="mt-3 flex items-start gap-2 rounded-xl bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800"><i data-lucide="circle-alert" class="mt-0.5 size-4 shrink-0"></i>Minimal {{ qty_fmt($service->min_qty) }} kg per layanan dan paket.</p>
                    <p class="hint">Ini hanya perkiraan. Berat aktual ditimbang di outlet; ditagih minimal {{ qty_fmt($service->min_qty) }} kg per layanan dan paket.</p>
                    <p class="mt-1 text-xs font-medium text-amber-700" x-show="belowMin" x-cloak>Di bawah minimum: ditagih minimal {{ qty_fmt($service->min_qty) }} kg.</p>
                @else
                    <p class="hint">Dihitung per pcs, tanpa minimum berat.</p>
                @endif
            </section>

            @if ($service->addons->isNotEmpty())
                <section class="card-soft card-pad">
                    <h2 class="section-title">{{ $siblings->isNotEmpty() ? '4' : '3' }}. Tambahan (opsional)</h2>
                    <template x-if="scents.length">
                        <div class="mt-3">
                            <label class="label" for="scent">Pewangi</label>
                            <select id="scent" class="input" x-model="scent">
                                <option value="">Tanpa pilihan khusus</option>
                                <template x-for="a in scents" :key="a.id"><option :value="a.id" x-text="a.name + (a.price ? ' (+' + fmt(a.price) + ')' : '')"></option></template>
                            </select>
                        </div>
                    </template>
                    <div class="mt-3 space-y-2">
                        <template x-for="a in others" :key="a.id">
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-line px-3 py-2.5">
                                <label class="flex flex-1 cursor-pointer items-center gap-3 text-sm">
                                    <input type="checkbox" class="size-4 rounded border-line text-primary" :checked="extras[a.id] !== undefined" @change="toggleExtra(a, $event.target.checked)">
                                    <span><span class="font-semibold" x-text="a.name"></span> <span class="text-muted" x-text="'+' + fmt(a.price) + (a.unit === 'kg' ? '/kg' : a.unit === 'pcs' ? '/pcs' : '/order')"></span></span>
                                </label>
                                <div class="flex items-center gap-1" x-show="a.unit === 'pcs' && extras[a.id] !== undefined" x-cloak>
                                    <button type="button" class="btn-outline btn-sm !px-2" @click="setExtraQty(a, extras[a.id] - 1)" aria-label="Kurangi"><i data-lucide="minus" class="size-3"></i></button>
                                    <span class="w-6 text-center text-sm font-bold" x-text="extras[a.id]"></span>
                                    <button type="button" class="btn-outline btn-sm !px-2" @click="setExtraQty(a, extras[a.id] + 1)" aria-label="Tambah"><i data-lucide="plus" class="size-3"></i></button>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>
            @endif

            <section class="card-soft card-pad">
                <h2 class="section-title">Jadwal kedatangan <span class="text-xs font-normal text-muted">(opsional, bisa diatur nanti)</span></h2>
                <p class="hint">Ketersediaan paket Kilat dan Super Kilat bergantung pada jam kedatangan Anda ke outlet.</p>
                <div class="mt-3 max-w-xs">
                    <label class="label" for="arrival-date">Tanggal</label>
                    <input id="arrival-date" type="date" class="input" x-model="date" :min="cfg.minDate" :max="cfg.maxDate" @change="loadSlots()">
                </div>
                <p class="mt-3 text-sm text-amber-700" x-show="slotsMsg" x-text="slotsMsg" x-cloak></p>
                <p class="mt-3 text-sm text-muted" x-show="loadingSlots" x-cloak>Memuat jam...</p>
                <div class="mt-3 flex flex-wrap gap-2" x-show="slots.length" x-cloak>
                    <template x-for="t in slots" :key="t">
                        <button type="button" class="btn-sm" :class="time === t ? 'btn-primary' : 'btn-outline'" @click="pickTime(t)" x-text="t.replace(':', '.')"></button>
                    </template>
                </div>
                <p class="mt-2 text-xs text-muted" x-show="date && !time && slots.length" x-cloak>Pilih jam kedatangan.</p>
            </section>
        </div>

        <aside class="lg:sticky lg:top-20 lg:self-start">
            <div class="card-soft card-pad space-y-3">
                <h2 class="section-title">Ringkasan estimasi</h2>
                <dl class="space-y-1.5 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted" x-text="variant ? variant.name : '-'"></dt><dd class="font-semibold" x-text="fmt(basePrice)"></dd></div>
                    <p class="text-xs text-muted" x-text="qtyLabel(billed) + ' {{ $service->unit_label }} x ' + fmt(variant ? variant.price : 0)"></p>
                    <template x-for="a in selectedAddons" :key="a.addon.id">
                        <div class="flex justify-between gap-3"><dt class="text-muted" x-text="a.addon.name"></dt><dd class="font-semibold" x-text="a.total ? fmt(a.total) : 'Gratis'"></dd></div>
                    </template>
                </dl>
                @if ($service->price_unit === 'kg')
                    <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800" x-show="belowMin" x-cloak>Ditagih minimal {{ qty_fmt($service->min_qty) }} kg.</p>
                @endif
                <div class="flex items-center justify-between border-t border-line pt-3"><span class="font-semibold">Estimasi total</span><span class="text-xl font-extrabold" x-text="fmt(total)"></span></div>
                <p class="text-xs text-muted">Ini perkiraan. Total final dihitung dari berat aktual setelah penimbangan di outlet.</p>
                <button class="btn-lime btn-lg min-h-12 w-full" :disabled="!canSubmit || submitting"><i data-lucide="shopping-cart" class="size-4"></i>Tambah ke keranjang</button>
                <p class="text-center text-xs text-red-600" x-show="variant && !isAvailable(variant)" x-cloak>Paket yang dipilih tidak tersedia untuk jadwal ini.</p>
                @if ($cartCount)<a href="{{ route('cart.index') }}" class="btn-outline w-full">Lihat keranjang ({{ $cartCount }})</a>@endif
            </div>
        </aside>
    </form>
</div>
@endsection
