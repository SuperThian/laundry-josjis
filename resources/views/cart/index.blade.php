@extends('layouts.public')
@section('title', 'Keranjang')
@section('content')
<div class="mx-auto max-w-6xl px-4 py-8">
    <div class="mb-6 rounded-3xl bg-gradient-to-r from-[#1746D1] to-[#2563EB] px-5 py-5 text-white sm:px-8"><h1 class="text-2xl font-extrabold text-white sm:text-3xl">Keranjang</h1></div>
    @if (! count($items))
        <div class="card-soft mt-5"><x-ui.empty icon="shopping-cart" title="Keranjang masih kosong" text="Pilih layanan dan paket yang Anda butuhkan.">
            <a href="{{ route('catalog.index') }}" class="btn-lime mt-4 min-h-11">Lihat layanan</a></x-ui.empty></div>
    @else
        <div class="mt-5 grid gap-6 lg:grid-cols-[1fr_340px]">
            <div class="space-y-4">
                @foreach ($items as $it)
                    @php($s = $it['snapshot'])
                    @php($av = $availability[$it['variant']->id] ?? null)
                    <div class="card-soft card-pad">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="break-words font-bold text-navy">{{ $s['service_name'] }}</p>
                                <p class="text-sm text-muted">{{ $s['speed_name'] }} - {{ rupiah($s['unit_price']) }}/{{ $s['price_unit'] }}</p>
                            </div>
                            <form method="POST" action="{{ route('cart.remove', $it['variant']->id) }}">@csrf @method('DELETE')
                                <button class="btn-ghost btn-sm min-h-11 text-red-600" aria-label="Hapus {{ $s['service_name'] }}"><i data-lucide="trash-2" class="size-4"></i>Hapus</button></form>
                        </div>
                        @if ($av && ! $av['available'])<p class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-xs font-medium text-red-700">{{ $av['reason'] }} Ubah jadwal kedatangan atau hapus paket ini.</p>@endif
                        <form method="POST" action="{{ route('cart.update', $it['variant']->id) }}" class="mt-3 flex flex-wrap items-end gap-3">
                            @csrf @method('PUT')
                            <div>
                                <label class="label" for="qty-{{ $it['variant']->id }}">Perkiraan {{ $s['price_unit'] === 'kg' ? 'berat (kg)' : 'jumlah (pcs)' }}</label>
                                <input id="qty-{{ $it['variant']->id }}" name="qty" type="number" step="{{ $s['price_unit'] === 'kg' ? '0.5' : '1' }}" min="{{ $s['price_unit'] === 'kg' ? '0.5' : '1' }}" value="{{ $s['price_unit'] === 'kg' ? rtrim(rtrim($it['estimated_qty'], '0'), '.') : (int) $it['estimated_qty'] }}" class="input min-h-11 w-32">
                            </div>
                            <button class="btn-outline btn-sm min-h-11">Perbarui</button>
                        </form>
                        <dl class="mt-3 space-y-1 border-t border-line pt-3 text-sm">
                            <div class="flex justify-between"><dt class="text-muted">{{ qty_fmt($it['priced']['billed_qty']) }} {{ $s['price_unit'] }} x {{ rupiah($s['unit_price']) }}</dt><dd>{{ rupiah($it['priced']['line_total']) }}</dd></div>
                            @foreach ($it['priced']['addons'] as $a)
                                <div class="flex justify-between"><dt class="text-muted">{{ $a['name'] }}{{ $a['unit'] === 'pcs' ? ' x'.(int) $a['qty'] : '' }}</dt><dd>{{ $a['total'] ? rupiah($a['total']) : 'Gratis' }}</dd></div>
                            @endforeach
                        </dl>
                        @if ($s['price_unit'] === 'kg' && bccomp($it['estimated_qty'], (string) $s['min_qty'], 2) < 0)<p class="mt-2 text-xs text-amber-700">Ditagih minimal {{ qty_fmt($s['min_qty']) }} kg untuk layanan ini.</p>@endif
                    </div>
                @endforeach
                <a href="{{ route('catalog.index') }}" class="btn-outline btn-sm min-h-11"><i data-lucide="plus" class="size-4"></i>Tambah layanan lain</a>
            </div>

            <aside class="space-y-4 lg:sticky lg:top-20 lg:self-start">
                <form method="POST" action="{{ route('cart.arrival') }}" class="card-soft card-pad">
                    @csrf @method('PUT')
                    <h2 class="section-title">Jadwal kedatangan</h2>
                    <p class="hint mb-3">Ketersediaan paket Kilat/Super Kilat mengikuti jam kedatangan Anda.</p>
                    @include('booking._arrival')
                    <button class="btn-outline btn-sm mt-3">Simpan jadwal</button>
                </form>
                <div class="card-soft card-pad space-y-3">
                    <h2 class="section-title">Estimasi biaya</h2>
                    <dl class="space-y-1.5 text-sm">
                        <div class="flex justify-between"><dt class="text-muted">Layanan</dt><dd>{{ rupiah($totals['subtotal']) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">Add-on</dt><dd>{{ rupiah($totals['addons_total']) }}</dd></div>
                        <div class="flex justify-between border-t border-line pt-2 text-lg font-extrabold text-navy"><dt>Estimasi total</dt><dd class="text-xl">{{ rupiah($totals['total']) }}</dd></div>
                    </dl>
                    <p class="rounded-lg bg-primary-50 px-3 py-2 text-xs text-primary-700">Ini hanya estimasi. Invoice final diterbitkan setelah cucian ditimbang, dan Anda dapat menyetujuinya sebelum diproses.</p>
                    @if ($blocked)
                        <button class="btn-primary min-h-11 w-full" disabled>Checkout</button>
                        <p class="text-xs text-red-600">Ada paket yang tidak tersedia untuk jadwal ini.</p>
                    @else
                        <a href="{{ route('checkout.show') }}" class="btn-lime btn-lg min-h-11 w-full">Lanjut ke checkout</a>
                    @endif
                </div>
            </aside>
        </div>
    @endif
</div>
@endsection
