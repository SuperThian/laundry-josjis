@extends('layouts.admin')
@section('title', 'Kasir')
@section('content')
<div x-data="pos({ catalog: @js($catalog), shift: {{ $shift ? 'true' : 'false' }}, lookupUrl: '{{ route('admin.pos.lookup') }}', customersUrl: '{{ route('admin.pos.customers') }}', restore: @js(old('cart_json')), canPay: {{ $canPay ? 'true' : 'false' }} })">
<x-ui.page-header title="Kasir" subtitle="Transaksi walk-in / WhatsApp, atau lanjutkan booking yang sudah ada.">
    @if ($shift)
        <span class="badge-green"><i data-lucide="clock" class="size-3"></i>Shift {{ $shift->shift_no }} terbuka · {{ $shift->opened_at->timezone('Asia/Jakarta')->format('H.i') }}</span>
        <a href="{{ route('admin.shifts.index') }}" class="btn-outline btn-sm">Shift</a>
    @else
        <span class="badge-amber">Belum ada shift terbuka</span>
        <a href="{{ route('admin.shifts.index') }}" class="btn-primary btn-sm"><i data-lucide="clock" class="size-4"></i>Buka shift</a>
    @endif
</x-ui.page-header>

{{-- Cari booking: scan / ketik, tidak membuat transaksi ganda --}}
<form class="card card-pad mb-4 flex flex-wrap items-end gap-3" @submit.prevent="lookup()">
    <div class="min-w-[240px] flex-1">
        <label class="label">Booking atau pesanan yang sudah ada</label>
        <input class="input" x-model="lookupQ" placeholder="Scan QR / ketik no. pesanan, kode pengambilan, atau token" autocomplete="off">
    </div>
    <button class="btn-primary" :disabled="lookupBusy"><i data-lucide="scan-line" class="size-4"></i><span x-text="lookupBusy ? 'Mencari...' : 'Cari pesanan'"></span></button>
    <p class="w-full text-xs text-red-600" x-show="lookupMsg" x-text="lookupMsg"></p>
</form>

<form method="POST" action="{{ route('admin.pos.store') }}" class="grid gap-4 xl:grid-cols-5" @submit="if (!valid) { $event.preventDefault(); return; } submitting = true">
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ $idem }}">
    <input type="hidden" name="cart_json" :value="JSON.stringify(cart)">

    {{-- Katalog --}}
    <div class="space-y-3 xl:col-span-3">
        <div class="flex gap-1.5 overflow-x-auto pb-1">
            <template x-for="c in catalog" :key="c.id"><button type="button" @click="activeCat = c.id" class="shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-semibold" :class="activeCat === c.id ? 'border-primary bg-primary text-white' : 'border-line bg-white hover:border-primary'" x-text="c.name"></button></template>
        </div>
        <p class="rounded-xl border border-dashed border-line p-6 text-center text-sm text-muted" x-show="catalog.length === 0">Belum ada layanan aktif. Tambahkan layanan di Master Data.</p>
        <div class="grid gap-3 sm:grid-cols-2">
            <template x-for="s in services" :key="s.id">
                <div class="card card-pad">
                    <div class="flex items-start justify-between gap-2"><div><p class="font-bold" x-text="s.name"></p><p class="text-[11px] text-muted" x-text="s.desc"></p></div>
                        <span class="badge-gray" x-text="s.unit === 'kg' ? 'per kg' : 'per pcs'"></span></div>
                    <p class="mt-1 text-[11px] text-muted" x-show="s.min > 0">Minimum pembayaran <span x-text="fmt(s.min)"></span> kg</p>
                    <div class="mt-3 space-y-1.5">
                        <template x-for="v in s.variants" :key="v.id">
                            <button type="button" @click="pick(s, v)" :disabled="!v.available" :title="v.reason || ''"
                                class="flex w-full items-center justify-between rounded-xl border px-3 py-2 text-left text-xs transition disabled:cursor-not-allowed disabled:bg-slate-50 disabled:opacity-60"
                                :class="inCart(v.id) ? 'border-primary bg-primary-50 ring-2 ring-primary/20' : 'border-line hover:border-primary'">
                                <span><span class="font-semibold" x-text="v.speed"></span><span class="block text-[10px] text-red-600" x-show="!v.available" x-text="v.reason"></span></span>
                                <span class="font-bold" x-text="rupiah(v.price) + '/' + (s.unit === 'kg' ? 'kg' : 'pcs')"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Keranjang & pembayaran --}}
    <div class="space-y-3 xl:col-span-2">
        <div class="card card-pad space-y-3">
            <h2 class="section-title">Pelanggan</h2>
            <div class="grid grid-cols-2 gap-2">
                <label class="choice p-2.5 text-xs font-semibold"><input type="radio" name="source" value="walk_in" x-model="source" class="sr-only">Walk-in</label>
                <label class="choice p-2.5 text-xs font-semibold"><input type="radio" name="source" value="whatsapp" x-model="source" class="sr-only">WhatsApp</label>
            </div>
            <template x-if="customer"><div class="flex items-center justify-between rounded-xl bg-primary-50 px-3 py-2 text-sm"><div><p class="font-semibold" x-text="customer.name"></p><p class="text-xs text-muted" x-text="customer.phone || ''"></p></div>
                <button type="button" class="btn-ghost btn-sm" @click="clearCustomer()">Ganti</button><input type="hidden" name="customer_id" :value="customer.id"></div></template>
            <template x-if="!customer"><div class="space-y-2">
                <div class="relative"><input class="input" x-model="custQuery" @input="searchCustomer()" placeholder="Cari pelanggan (nama / HP) atau kosongkan = Pelanggan umum" autocomplete="off">
                    <ul class="absolute z-20 mt-1 w-full overflow-hidden rounded-xl border border-line bg-white shadow-lg" x-show="custResults.length" x-cloak>
                        <template x-for="c in custResults" :key="c.id"><li><button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-primary-50" @click="chooseCustomer(c)"><span class="font-semibold" x-text="c.name"></span> <span class="text-xs text-muted" x-text="c.phone || ''"></span></button></li></template></ul></div>
                <div class="grid gap-2 sm:grid-cols-2"><input class="input" name="name" x-model="name" placeholder="Nama (opsional)" maxlength="120"><input class="input" name="phone" x-model="phone" placeholder="No. HP (opsional)" maxlength="30"></div>
                <input class="input" type="email" name="email" x-model="email" placeholder="Email (opsional, untuk notifikasi)">
            </div></template>
            <input class="input" name="notes" x-model="notes" placeholder="Catatan pesanan (opsional)" maxlength="500">
        </div>

        <div class="card card-pad">
            <h2 class="section-title mb-2">Keranjang</h2>
            <p class="py-4 text-center text-sm text-muted" x-show="cart.length === 0">Pilih layanan dan paket di sebelah kiri.</p>
            <div class="space-y-3">
                <template x-for="(l, i) in cart" :key="l.variantId">
                    <div class="rounded-xl border border-line p-3">
                        <div class="flex items-start justify-between gap-2"><div><p class="text-sm font-semibold" x-text="service(l.serviceId).name"></p><p class="text-[11px] text-muted" x-text="l.speed"></p></div>
                            <button type="button" class="text-muted hover:text-red-600" @click="remove(i)" aria-label="Hapus"><i data-lucide="x" class="size-4"></i></button></div>
                        <div class="mt-2 flex items-end gap-2">
                            <div class="w-28"><label class="label" x-text="service(l.serviceId).unit === 'kg' ? 'Berat aktual (kg)' : 'Jumlah (pcs)'"></label>
                                <input class="input text-right" inputmode="decimal" x-model="l.qty" :name="'items[' + i + '][qty]'" required></div>
                            <input type="hidden" :name="'items[' + i + '][variant_id]'" :value="l.variantId">
                            <p class="ml-auto text-right text-sm font-bold" x-text="rupiah(lineCalc()[i].line + lineCalc()[i].add)"></p>
                        </div>
                        <p class="mt-1 text-[11px] text-amber-700" x-show="lineCalc()[i].below">Di bawah minimum: ditagih <span x-text="fmt(service(l.serviceId).min)"></span> kg.</p>
                        <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1" x-show="service(l.serviceId).addons.length">
                            <template x-for="a in service(l.serviceId).addons" :key="a.id">
                                <label class="flex items-center gap-1 text-[11px]"><input type="checkbox" class="rounded border-line text-primary" :checked="!!l.addons[a.id]" @change="toggleAddon(l, a, $event.target.checked)"> <span x-text="a.name + ' ' + rupiah(a.price) + (a.unit === 'order' ? '' : '/' + a.unit)"></span>
                                    <input x-show="a.unit === 'pcs' && l.addons[a.id]" type="number" min="1" class="input w-14 py-0.5 text-[11px]" x-model.number="l.addons[a.id]"></label>
                            </template>
                        </div>
                        <template x-for="(q, aid) in l.addons" :key="aid"><input type="hidden" :name="'items[' + i + '][addons][' + aid + ']'" :value="q"></template>
                    </div>
                </template>
            </div>
            <div class="mt-3 flex items-center justify-between border-t border-line pt-3"><span class="text-sm text-muted">Total (perkiraan tampilan)</span><span class="text-xl font-extrabold" x-text="rupiah(total)"></span></div>
        </div>

        <div class="card card-pad space-y-3">
            <h2 class="section-title">Pembayaran</h2>
            <div class="grid grid-cols-2 gap-2">
                <label class="choice p-2.5 text-xs font-semibold"><input type="radio" name="payment_term" value="now" x-model="payTerm" class="sr-only">Bayar sekarang</label>
                <label class="choice p-2.5 text-xs font-semibold"><input type="radio" name="payment_term" value="on_pickup" x-model="payTerm" class="sr-only">Bayar saat pengambilan</label>
            </div>
            <div x-show="payTerm === 'now'" class="space-y-2">
                <select class="input" name="pay_method" x-model="method" :disabled="payTerm !== 'now'">
                    @if ($canPay)<option value="cash">Tunai</option><option value="transfer">Transfer manual</option>@endif
                    <option value="midtrans">Lanjut ke tautan Midtrans Sandbox</option>
                </select>
                <template x-if="method === 'cash'"><div>
                    <p class="mb-2 rounded-lg bg-amber-50 p-2 text-xs text-amber-800" x-show="!shift">Pembayaran tunai memerlukan shift terbuka. <a href="{{ route('admin.shifts.index') }}" class="font-bold underline">Buka shift</a>.</p>
                    <input class="input" type="number" name="tendered" x-model="tendered" min="0" placeholder="Uang diterima (Rp)">
                    <p class="mt-1 text-xs" x-show="change > 0">Kembalian: <b x-text="rupiah(change)"></b></p></div></template>
                <template x-if="method === 'transfer'"><input class="input" name="reference" x-model="reference" maxlength="120" placeholder="Referensi / bukti transfer"></template>
                <p class="text-[11px] text-muted" x-show="method === 'midtrans'">Transaksi disimpan; kirim tautan pelacakan ke pelanggan untuk membayar. Sandbox bukan uang sungguhan.</p>
            </div>
            <p class="text-[11px] text-muted" x-show="payTerm === 'on_pickup'">Tagihan dibayar saat cucian diambil; serah terima ditolak bila belum lunas.</p>
            <button class="btn-primary btn-lg w-full" :disabled="!valid || submitting"><i data-lucide="receipt-text" class="size-5"></i><span x-text="submitting ? 'Menyimpan...' : 'Simpan transaksi & cetak nota'"></span></button>
        </div>
    </div>
</form>
</div>
@endsection
