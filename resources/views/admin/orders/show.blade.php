@extends('layouts.admin')
@section('title', 'Pesanan '.$order->order_no)
@php
    $canManage = auth()->user()->can('orders.manage');
    $weighable = in_array($order->status, ['received', 'weighing'], true);
    $final = $order->total > 0;
    $weighData = $order->items->map(function ($it) {
        $cur = $it->addons->pluck('qty', 'addon_id');
        return [
            'id' => $it->id, 'name' => $it->service_name, 'unit' => $it->price_unit, 'price' => (int) $it->unit_price,
            'min' => (float) ($it->min_qty ?? 0), 'step' => (float) ($it->rounding_step ?? 0),
            'qty' => (string) ($it->actual_qty ?? $it->estimated_qty),
            'addons' => ($it->service?->addons ?? collect())->where('is_active', true)->map(fn ($a) => [
                'id' => $a->id, 'name' => $a->name, 'unit' => $a->unit, 'price' => (int) $a->price,
                'on' => $cur->has($a->id), 'qty' => (int) ($cur[$a->id] ?? 1),
            ])->values(),
        ];
    })->values();
@endphp
@section('content')
<x-ui.page-header :title="$order->order_no" :subtitle="'Dibuat '.wib($order->created_at).' · '.$order->source_label">
    <x-ui.order-status :status="$order->status" /><x-ui.payment-status :status="$order->payment_status" />
    <a href="{{ route('admin.orders.nota', $order) }}" target="_blank" class="btn-outline btn-sm"><i data-lucide="printer" class="size-4"></i>Nota</a>
    <a href="{{ route('admin.orders.label', $order) }}" target="_blank" class="btn-outline btn-sm"><i data-lucide="tag" class="size-4"></i>Label</a>
    <a href="{{ route('admin.orders.index') }}" class="btn-ghost btn-sm">Daftar</a>
</x-ui.page-header>

<div class="grid gap-4 xl:grid-cols-3">
<div class="space-y-4 xl:col-span-2">

    @if ($order->isPreArrival() || $order->status === 'no_show')
        <div class="card card-pad flex flex-wrap items-center justify-between gap-3 border-primary/30 bg-primary-50/50">
            <div><p class="font-semibold">Cucian belum diterima</p><p class="text-xs text-muted">Jadwal kedatangan {{ wib($order->arrival_at, 'l, d M · H.i') }}. Terima cucian untuk mulai menimbang (tidak membuat pesanan baru).</p></div>
            @can('bookings.manage')<a href="{{ route('admin.bookings.show', $order) }}" class="btn-primary btn-sm">Kelola booking</a>@endcan
        </div>
    @endif

    {{-- Item --}}
    <div class="card overflow-hidden">
        <div class="flex items-center justify-between px-5 pt-4"><h2 class="section-title">Item pesanan</h2><span class="text-xs text-muted">{{ $final ? 'Total final' : 'Estimasi (final setelah ditimbang)' }}</span></div>
        <div class="overflow-x-auto"><table class="tbl mt-3">
            <thead><tr><th>Layanan</th><th>Paket</th><th class="text-right">Harga satuan</th><th class="text-right">Estimasi</th><th class="text-right">Aktual</th><th class="text-right">Ditagih</th><th class="text-right">Total</th><th>Deadline</th></tr></thead>
            <tbody>
            @foreach ($order->items as $it)
                <tr>
                    <td class="font-medium">{{ $it->service_name }}<p class="text-[11px] font-normal text-muted">{{ $it->category_name }}</p>
                        @foreach ($it->addons as $a)<p class="text-[11px] text-muted">+ {{ $a->name }} · {{ rupiah($a->total) }}</p>@endforeach</td>
                    <td>{{ $it->speed_name }}<p class="text-[11px] text-muted">{{ $it->status_label }}</p></td>
                    <td class="text-right">{{ rupiah($it->unit_price) }}/{{ $it->unit_label }}</td>
                    <td class="text-right">{{ qty_fmt($it->estimated_qty) }}</td>
                    <td class="text-right">{{ $it->actual_qty !== null ? qty_fmt($it->actual_qty) : '-' }}</td>
                    <td class="text-right">{{ $it->billed_qty !== null ? qty_fmt($it->billed_qty).' '.$it->unit_label : '-' }}</td>
                    <td class="text-right font-semibold">{{ rupiah($it->total) }}</td>
                    <td>@if ($it->deadline_at)<x-ui.deadline :indicator="$it->deadlineIndicator()" :at="$it->deadline_at" />@else<span class="text-muted">-</span>@endif</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot><tr><td colspan="6" class="px-3 py-2 text-right text-xs text-muted">Layanan {{ rupiah($order->subtotal) }} + add-on {{ rupiah($order->addons_total) }}</td>
                <td class="px-3 py-2 text-right font-bold">{{ rupiah($final ? $order->total : $order->estimated_total) }}</td><td></td></tr></tfoot>
        </table></div>
        @if ($order->notes)<p class="border-t border-line px-5 py-3 text-sm"><span class="font-semibold">Catatan:</span> {{ $order->notes }}</p>@endif
    </div>

    {{-- Timbang --}}
    @if ($weighable && $canManage)
    <div class="card card-pad" x-data="{
        items: @js($weighData),
        num(v) { return parseFloat(String(v).replace(',', '.')) || 0; },
        billed(i) { let q = this.num(i.qty); if (i.unit === 'pcs') return Math.ceil(q); if (i.step > 0) q = Math.ceil(q / i.step) * i.step; if (i.min > 0 && q < i.min) q = i.min; return q; },
        lines() { const seen = {}; return this.items.map(i => { const b = this.billed(i); let add = 0; i.addons.forEach(a => { if (!a.on) return; if (a.unit === 'kg') add += Math.round(a.price * b); else if (a.unit === 'pcs') add += a.price * Math.max(1, parseInt(a.qty) || 1); else if (!seen[a.id]) { add += a.price; seen[a.id] = 1; } }); return { b, line: Math.round(i.price * b), add }; }); },
        total() { return this.lines().reduce((s, l) => s + l.line + l.add, 0); },
        fmt(n) { return String(n).replace('.', ','); }
    }">
        <h2 class="section-title">Penimbangan</h2>
        <p class="mb-4 text-xs text-muted">Isi berat/jumlah aktual. Berat kiloan ditagih sesuai aktual dengan minimum pembayaran per layanan. Tampilan di bawah hanya perkiraan; server menghitung ulang saat disimpan.</p>
        <form method="POST" action="{{ route('admin.orders.weigh', $order) }}" class="space-y-3">
            @csrf
            <template x-for="(it, n) in items" :key="it.id">
                <div class="rounded-xl border border-line p-3">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div class="min-w-0 flex-1"><p class="text-sm font-semibold" x-text="it.name"></p>
                            <p class="text-[11px] text-muted" x-show="it.min > 0 && num(it.qty) < it.min">Di bawah minimum: ditagih <span x-text="fmt(it.min)"></span> kg.</p></div>
                        <div class="w-36"><label class="label" x-text="it.unit === 'kg' ? 'Berat aktual (kg)' : 'Jumlah aktual (pcs)'"></label>
                            <input class="input text-right" inputmode="decimal" x-model="it.qty" :name="'actuals[' + it.id + ']'" required></div>
                        <div class="w-40 text-right text-sm"><p class="text-[11px] text-muted">Ditagih <span x-text="fmt(lines()[n].b)"></span> <span x-text="it.unit"></span></p><p class="font-bold" x-text="rupiah(lines()[n].line + lines()[n].add)"></p></div>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1.5" x-show="it.addons.length">
                        <template x-for="a in it.addons" :key="a.id">
                            <label class="flex items-center gap-1.5 text-xs">
                                <input type="checkbox" class="rounded border-line text-primary" x-model="a.on">
                                <span x-text="a.name + ' (' + rupiah(a.price) + (a.unit === 'order' ? '/order' : '/' + a.unit) + ')'"></span>
                                <input x-show="a.unit === 'pcs' && a.on" type="number" min="1" class="input w-16 py-1 text-xs" x-model.number="a.qty">
                                <input type="hidden" :name="'addons[' + it.id + '][' + a.id + ']'" :value="a.on ? (a.unit === 'pcs' ? a.qty : 1) : 0">
                            </label>
                        </template>
                    </div>
                </div>
            </template>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3">
                <p class="text-sm">Perkiraan total: <span class="text-lg font-extrabold" x-text="rupiah(total())"></span></p>
                <div class="flex gap-2">
                    <button class="btn-outline btn-sm">Simpan penimbangan</button>
                    <button class="btn-primary btn-sm" name="after" value="approve">Simpan &amp; setujui di kasir</button>
                </div>
            </div>
        </form>
    </div>
    @endif

    {{-- Invoice menunggu persetujuan --}}
    @if ($order->status === 'weighing' && $canManage)
        <div class="card card-pad flex flex-wrap items-center justify-between gap-3 border-amber-200 bg-amber-50/60">
            <div><p class="font-semibold">Invoice final menunggu persetujuan</p><p class="text-xs text-muted">Pelanggan dapat menyetujui online, atau setujui langsung di kasir bila pelanggan hadir. Deadline dihitung dari saat persetujuan.</p></div>
            <form method="POST" action="{{ route('admin.orders.approve', $order) }}">@csrf<button class="btn-primary btn-sm">Setujui invoice di kasir</button></form>
        </div>
    @endif

    @if ($order->status === 'invoice_approved')
        @can('production.manage')
        <div class="card card-pad flex flex-wrap items-center justify-between gap-3">
            <div><p class="font-semibold">Siap diproduksi</p><p class="text-xs text-muted">Invoice sudah disetujui. Mulai produksi untuk menjalankan tahapan tiap item.</p></div>
            <form method="POST" action="{{ route('admin.production.start', $order) }}">@csrf<button class="btn-primary btn-sm">Mulai produksi</button></form>
        </div>
        @endcan
    @endif

    @if ($order->status === 'ready_for_pickup')
        @can('pickup.manage')<div class="card card-pad flex flex-wrap items-center justify-between gap-3 border-emerald-200 bg-emerald-50/60"><p class="font-semibold">Cucian siap diambil</p><a href="{{ route('admin.pickup.index', ['q' => $order->order_no]) }}" class="btn-primary btn-sm">Buka serah terima</a></div>@endcan
    @endif

    @if ($options && $canManage)
    <div class="card card-pad">
        <h2 class="section-title mb-1">Ubah paket</h2>
        <p class="mb-3 text-xs text-muted">Hanya paket dari layanan yang sama yang tersedia saat ini. Bila invoice sudah terbit, pesanan kembali ke tahap timbang.</p>
        <div class="space-y-2">@include('admin.orders._variant', ['route' => 'admin.orders.variant'])</div>
    </div>
    @endif

    {{-- Timeline --}}
    <div class="card card-pad">
        <h2 class="section-title mb-3">Riwayat status</h2>
        <ol class="relative space-y-4 border-l border-line pl-5">
            @foreach ($order->histories as $h)
                <li class="relative"><span class="absolute -left-[26px] top-1 size-2.5 rounded-full {{ $loop->first ? 'bg-primary' : 'bg-line' }}"></span>
                    <p class="text-sm font-semibold">{{ \App\Models\Order::STATUS_LABELS[$h->to_status] ?? $h->to_status }}</p>
                    @if ($h->note)<p class="text-xs">{{ $h->note }}</p>@endif
                    <p class="text-[11px] text-muted">{{ wib($h->created_at, 'd M Y, H.i') }} · {{ $h->user?->name ?? 'Sistem/Pelanggan' }}</p></li>
            @endforeach
        </ol>
    </div>
</div>

<div class="space-y-4">
    <div class="card card-pad text-sm">
        <h2 class="section-title mb-2">Pelanggan</h2>
        <p class="font-semibold">{{ $order->customer_name }}</p>
        <p class="text-muted">{{ $order->customer_phone ?: 'Tanpa nomor HP' }}</p>
        @if ($order->customer_email)<p class="text-muted">{{ $order->customer_email }}</p>@endif
        <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-1 text-xs">
            <dt class="text-muted">Kode pengambilan</dt><dd class="font-mono font-bold tracking-wider">{{ $order->pickup_code }}</dd>
            @if ($order->arrival_at)<dt class="text-muted">Kedatangan</dt><dd>{{ wib($order->arrival_at, 'd M, H.i') }}</dd>@endif
            @if ($order->received_at)<dt class="text-muted">Diterima</dt><dd>{{ wib($order->received_at, 'd M, H.i') }}</dd>@endif
            @if ($order->deadline_at)<dt class="text-muted">Deadline</dt><dd>{{ wib($order->deadline_at, 'd M, H.i') }}</dd>@endif
            @if ($order->picked_up_at)<dt class="text-muted">Diambil oleh</dt><dd>{{ $order->picked_up_by_name }}</dd>@endif
            @if ($order->cancel_reason)<dt class="text-muted">Alasan batal</dt><dd>{{ $order->cancel_reason }}</dd>@endif
        </dl>
        @if ($order->customer && ! $order->customer->is_generic && auth()->user()->can('customers.manage'))<a class="mt-3 inline-block text-xs font-semibold text-primary" href="{{ route('admin.customers.show', $order->customer) }}">Lihat profil pelanggan</a>@endif
    </div>

    {{-- Pembayaran --}}
    <div class="card card-pad text-sm">
        <div class="mb-2 flex items-center justify-between"><h2 class="section-title">Pembayaran</h2><x-ui.payment-status :status="$order->payment_status" /></div>
        <dl class="grid grid-cols-2 gap-y-1 text-xs">
            <dt class="text-muted">Total</dt><dd class="text-right font-semibold">{{ rupiah($order->total) }}</dd>
            <dt class="text-muted">Dibayar</dt><dd class="text-right">{{ rupiah($order->paid_total) }}</dd>
            @if ($order->refunded_total)<dt class="text-muted">Direfund</dt><dd class="text-right">{{ rupiah($order->refunded_total) }}</dd>@endif
            <dt class="font-semibold">Sisa tagihan</dt><dd class="text-right text-base font-extrabold">{{ rupiah($order->balance) }}</dd>
            <dt class="text-muted">Termin</dt><dd class="text-right">{{ $order->payment_term === 'on_pickup' ? 'Bayar saat pengambilan' : 'Bayar sekarang' }}</dd>
        </dl>

        @if ($canManage && ! $order->isTerminal())
            <form method="POST" action="{{ route('admin.orders.term', $order) }}" class="mt-3 flex gap-2">@csrf
                <select name="payment_term" class="input py-1.5 text-xs"><option value="now" @selected($order->payment_term === 'now')>Bayar sekarang</option><option value="on_pickup" @selected($order->payment_term === 'on_pickup')>Bayar saat pengambilan</option></select>
                <button class="btn-outline btn-sm">Simpan</button></form>
        @endif

        @can('payments.record')
        @if ($payable)
            <form method="POST" action="{{ route('admin.orders.pay', $order) }}" class="mt-4 space-y-2.5 border-t border-line pt-4" x-data="{ method: 'cash', amount: {{ $order->balance }}, tendered: '' }">
                @csrf
                <p class="text-xs font-bold">Catat pembayaran</p>
                <div class="grid grid-cols-2 gap-2">
                    <label class="choice p-2.5 text-xs font-semibold"><input type="radio" name="method" value="cash" x-model="method" class="sr-only">Tunai</label>
                    <label class="choice p-2.5 text-xs font-semibold"><input type="radio" name="method" value="transfer" x-model="method" class="sr-only">Transfer</label>
                </div>
                <x-form.field label="Nominal (Rp)"><input class="input" type="number" name="amount" x-model.number="amount" min="1" max="{{ $order->balance }}" required></x-form.field>
                <template x-if="method === 'cash'"><div>
                    @unless ($shift)<p class="mb-2 rounded-lg bg-amber-50 p-2 text-xs text-amber-800">Belum ada shift terbuka. <a class="font-bold underline" href="{{ route('admin.shifts.index') }}">Buka shift</a> untuk menerima tunai.</p>@endunless
                    <x-form.field label="Uang diterima (Rp)"><input class="input" type="number" name="tendered" x-model.number="tendered" min="0"></x-form.field>
                    <p class="mt-1 text-xs" x-show="tendered >= amount && amount > 0">Kembalian: <b x-text="rupiah(tendered - amount)"></b></p>
                </div></template>
                <template x-if="method === 'transfer'"><x-form.field label="Referensi / bukti transfer"><input class="input" name="reference" maxlength="120" required></x-form.field></template>
                <button class="btn-primary w-full">Catat pembayaran</button>
            </form>
            <div class="mt-4 border-t border-line pt-3" x-data="{ copied: false }">
                <p class="text-xs font-bold">Bayar online (Midtrans Sandbox)</p>
                <p class="mb-2 text-[11px] text-muted">Pelanggan membuka halaman pelacakan untuk membayar. Pembayaran Sandbox bukan uang sungguhan dan dilaporkan terpisah.@unless ($midtrans) Kunci Midtrans belum dikonfigurasi di .env.@endunless</p>
                <div class="flex gap-2"><input readonly class="input py-1.5 text-xs" value="{{ $trackingUrl }}" x-ref="u"><button type="button" class="btn-outline btn-sm" @click="navigator.clipboard.writeText($refs.u.value); copied = true; setTimeout(() => copied = false, 1500)"><span x-text="copied ? 'Tersalin' : 'Salin'"></span></button></div>
            </div>
        @elseif ($order->balance <= 0 && $order->paid_total > 0)
            <p class="mt-3 rounded-lg bg-emerald-50 p-2 text-xs text-emerald-800">Pesanan sudah lunas.</p>
        @elseif (! $order->hasInvoice() && ! $order->isTerminal())
            <p class="mt-3 text-xs text-muted">Pembayaran dapat dicatat setelah invoice final terbit.</p>
        @endif
        @endcan

        @if ($order->payments->isNotEmpty())
            <ul class="mt-4 space-y-2 border-t border-line pt-3 text-xs">
                @foreach ($order->payments as $p)
                    <li class="flex items-start justify-between gap-2"><div><p class="font-semibold">{{ $p->method_label }}@if ($p->is_sandbox) <x-ui.badge tone="amber">Sandbox</x-ui.badge>@endif</p>
                        <p class="text-muted">{{ $p->paid_at ? wib($p->paid_at, 'd M, H.i') : wib($p->created_at, 'd M, H.i') }}@if ($p->receiver) · {{ $p->receiver->name }}@endif @if ($p->reference) · {{ $p->reference }}@endif</p>
                        @if ($p->note)<p class="text-amber-700">{{ $p->note }}</p>@endif</div>
                        <div class="text-right"><p class="font-bold">{{ rupiah($p->amount) }}</p><span class="text-muted">{{ \App\Models\Payment::STATUS_LABELS[$p->status] ?? $p->status }}</span></div></li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Pembatalan --}}
    @if ($canManage && in_array($order->status, \App\Models\Order::CANCELLABLE_BY_ADMIN, true))
        <div class="card card-pad">
            <h2 class="section-title mb-2">Batalkan pesanan</h2>
            <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="space-y-2" onsubmit="return confirm('Batalkan pesanan {{ $order->order_no }}? Tindakan ini tidak dapat diurungkan.')">@csrf
                <input class="input" name="reason" placeholder="Alasan pembatalan" maxlength="200" required>
                <button class="btn-danger btn-sm w-full">Batalkan pesanan</button></form>
        </div>
    @endif

    {{-- Refund --}}
    @if ($order->refunds->isNotEmpty() || (auth()->user()->can('refunds.request') && $refundable > 0))
    <div class="card card-pad text-sm" id="refund">
        <h2 class="section-title mb-2">Refund</h2>
        @foreach ($order->refunds as $rf)
            <a href="{{ route('admin.refunds.show', $rf) }}" class="mb-2 flex items-center justify-between rounded-lg border border-line px-3 py-2 text-xs hover:border-primary"><span>{{ rupiah($rf->amount) }}</span><x-ui.badge :tone="['requested' => 'amber', 'approved' => 'blue', 'rejected' => 'red', 'completed' => 'green'][$rf->status]">{{ \App\Models\Refund::STATUS_LABELS[$rf->status] }}</x-ui.badge></a>
        @endforeach
        @can('refunds.request')
        @if ($refundable > 0)
            <form method="POST" action="{{ route('admin.refunds.store') }}" class="mt-2 space-y-2 border-t border-line pt-3">@csrf
                <input type="hidden" name="order_id" value="{{ $order->id }}">
                <p class="text-xs font-bold">Ajukan refund <span class="font-normal text-muted">(maks. {{ rupiah($refundable) }})</span></p>
                <input class="input" type="number" name="amount" value="{{ $refundable }}" min="1" max="{{ $refundable }}" required>
                <textarea class="input" name="reason" rows="2" placeholder="Alasan refund" required></textarea>
                <button class="btn-outline btn-sm w-full">Ajukan refund</button></form>
        @endif
        @endcan
    </div>
    @endif

    @if ($order->invoices->isNotEmpty())
        <div class="card card-pad text-xs"><h2 class="section-title mb-2">Invoice</h2>
            @foreach ($order->invoices as $iv)<div class="flex items-center justify-between border-b border-line/60 py-1.5 last:border-0"><div><p class="font-semibold">{{ $iv->invoice_no }}</p><p class="text-muted">{{ wib($iv->issued_at, 'd M, H.i') }}@if ($iv->approval_method) · {{ $iv->approval_method === 'counter' ? 'disetujui di kasir' : 'disetujui online' }}@endif</p></div>
                <div class="text-right"><p class="font-bold">{{ rupiah($iv->total) }}</p><x-ui.badge :tone="['issued' => 'amber', 'approved' => 'green', 'void' => 'gray'][$iv->status]">{{ ['issued' => 'Diterbitkan', 'approved' => 'Disetujui', 'void' => 'Dibatalkan'][$iv->status] }}</x-ui.badge></div></div>@endforeach</div>
    @endif

    @if ($order->complaints->isNotEmpty())
        <div class="card card-pad text-xs"><h2 class="section-title mb-2">Komplain</h2>
            @foreach ($order->complaints as $c)<a href="{{ auth()->user()->can('complaints.manage') ? route('admin.complaints.show', $c) : '#' }}" class="block border-b border-line/60 py-1.5 last:border-0"><p class="font-semibold">{{ $c->ticket_no }} · {{ $c->subject }}</p><p class="text-muted">{{ \App\Models\Complaint::STATUS_LABELS[$c->status] ?? $c->status }}</p></a>@endforeach</div>
    @endif
</div>
</div>
@endsection
