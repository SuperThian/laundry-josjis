@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
<x-ui.page-header title="Dashboard" subtitle="Ringkasan operasional Laundry Josjis hari ini." />

@php
    $tiles = [
        ['Booking hari ini', $cards['bookings_today'], 'calendar-check', 'admin.bookings.index', 'text-primary bg-primary-50'],
        ['Belum datang', $cards['not_arrived'], 'clock', 'admin.bookings.index', 'text-amber-700 bg-amber-50'],
        ['Pesanan baru', $cards['new_orders'], 'receipt-text', 'admin.orders.index', 'text-primary bg-primary-50'],
        ['Sedang diproses', $cards['in_progress'], 'washing-machine', 'admin.production.index', 'text-amber-700 bg-amber-50'],
        ['Siap diambil', $cards['ready'], 'package-check', 'admin.pickup.index', 'text-emerald-700 bg-emerald-50'],
        ['Mendekati deadline', $cards['near_deadline'], 'alarm-clock', 'admin.production.index', 'text-amber-700 bg-amber-50'],
        ['Terlambat', $cards['late'], 'triangle-alert', 'admin.production.index', 'text-red-700 bg-red-50'],
    ];
@endphp

<div class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-7">
    @foreach ($tiles as [$label, $n, $icon, $route, $tone])
        @php($href = Route::has($route) ? route($route) : '#')
        <a href="{{ $href }}" class="card p-4 transition hover:border-primary/40">
            <span class="mb-3 grid size-9 place-items-center rounded-xl {{ $tone }}"><i data-lucide="{{ $icon }}" class="size-[18px]"></i></span>
            <p class="text-2xl font-extrabold leading-none">{{ $n }}</p>
            <p class="mt-1.5 text-xs text-muted">{{ $label }}</p>
        </a>
    @endforeach
</div>

<div class="mt-4 grid gap-4 xl:grid-cols-3">
    @if ($canFinance)
        <section class="card card-pad xl:col-span-2">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="section-title">Pendapatan 14 hari terakhir</h2>
                    <p class="text-xs text-muted">Uang riil diterima (tanpa transaksi Sandbox), sudah dikurangi refund.</p>
                </div>
                <div class="flex gap-5 text-right">
                    <div><p class="text-[11px] text-muted">Hari ini</p><p class="font-extrabold">{{ rupiah($finance['today']) }}</p></div>
                    <div><p class="text-[11px] text-muted">Bulan ini</p><p class="font-extrabold">{{ rupiah($finance['month']) }}</p></div>
                </div>
            </div>
            <div class="h-56"><canvas id="trendChart" aria-label="Grafik pendapatan"></canvas></div>
        </section>
        <section class="card card-pad">
            <h2 class="section-title">Keuangan</h2>
            <dl class="mt-3 divide-y divide-line text-sm">
                <div class="flex items-center justify-between py-2.5"><dt class="text-muted">Tagihan belum lunas</dt><dd class="font-bold text-red-600">{{ rupiah($finance['unpaid']) }}</dd></div>
                <div class="flex items-center justify-between py-2.5"><dt class="text-muted">Jumlah pesanan belum lunas</dt><dd class="font-bold">{{ $finance['unpaid_count'] }}</dd></div>
                <div class="flex items-center justify-between py-2.5"><dt class="text-muted">Transaksi Sandbox bulan ini</dt><dd class="font-bold text-muted">{{ rupiah($finance['sandbox']) }}</dd></div>
            </dl>
            <p class="mt-2 text-[11px] text-muted">Transaksi Midtrans Sandbox bukan uang asli dan tidak dihitung sebagai pendapatan.</p>
        </section>
    @endif

    <section class="card card-pad">
        <h2 class="section-title">Layanan terlaris (30 hari)</h2>
        @if ($services->isEmpty())
            <x-ui.empty icon="chart-column" title="Belum ada transaksi" text="Statistik layanan muncul setelah ada pesanan." />
        @else
            <div class="mt-3 h-52"><canvas id="svcChart" aria-label="Statistik layanan"></canvas></div>
        @endif
    </section>

    <section class="card card-pad">
        <div class="flex items-center justify-between">
            <h2 class="section-title">Perlu perhatian</h2>
            @if (Route::has('admin.production.index'))<a href="{{ route('admin.production.index') }}" class="text-xs font-semibold text-primary">Lihat produksi</a>@endif
        </div>
        @forelse ($urgent as $it)
            <div class="flex items-center justify-between gap-3 border-b border-line/70 py-2.5 last:border-0">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold">{{ $it->service_name }} <span class="font-normal text-muted">· {{ $it->speed_name }}</span></p>
                    <p class="text-xs text-muted">{{ $it->order->order_no }} · {{ $it->order->customer_name }}</p>
                </div>
                <x-ui.deadline :indicator="$it->deadlineIndicator()" :at="$it->deadline_at" />
            </div>
        @empty
            <x-ui.empty icon="circle-check" title="Tidak ada deadline mendesak" text="Semua cucian yang diproses masih aman." />
        @endforelse
    </section>

    <section class="card card-pad">
        <div class="flex items-center justify-between">
            <h2 class="section-title">Shift kasir</h2>
            @if (Route::has('admin.shifts.index'))<a href="{{ route('admin.shifts.index') }}" class="text-xs font-semibold text-primary">Kelola shift</a>@endif
        </div>
        @forelse ($openShifts as $row)
            @php($s = $row['shift'])
            <div class="mt-3 rounded-xl border border-line p-3 text-sm">
                <div class="flex items-center justify-between"><p class="font-semibold">{{ $s->user->name }} <span class="text-xs font-normal text-muted">· Shift {{ $s->shift_no }}</span></p><x-ui.badge tone="green">Terbuka</x-ui.badge></div>
                <p class="text-xs text-muted">Sejak {{ wib($s->opened_at, 'H.i') }}</p>
                <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 text-xs">
                    <dt class="text-muted">Penjualan tunai</dt><dd class="text-right font-semibold">{{ rupiah($row['sum']['cash_sales']) }}</dd>
                    <dt class="text-muted">Transfer</dt><dd class="text-right font-semibold">{{ rupiah($row['sum']['transfer']) }}</dd>
                    <dt class="text-muted">Kas seharusnya</dt><dd class="text-right font-bold">{{ rupiah($row['sum']['expected_cash']) }}</dd>
                </dl>
            </div>
        @empty
            <x-ui.empty icon="clock" title="Tidak ada shift terbuka" text="Buka shift untuk menerima pembayaran tunai." />
        @endforelse
        @if ($myShift === null && Route::has('admin.shifts.index') && auth()->user()->can('shifts.manage'))
            <a href="{{ route('admin.shifts.index') }}" class="btn-accent btn-sm mt-3 w-full">Buka shift saya</a>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const navy = '#10214B', primary = '#1746D1';
    @if ($canFinance)
    new Chart(document.getElementById('trendChart'), {
        type: 'bar',
        data: { labels: @json($trend['labels']), datasets: [{ data: @json($trend['values']), backgroundColor: primary, borderRadius: 6, maxBarThickness: 22 }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => rupiah(c.parsed.y) } } },
            scales: { y: { beginAtZero: true, ticks: { callback: v => v >= 1000 ? (v / 1000) + 'rb' : v }, grid: { color: '#eef1f7' } }, x: { grid: { display: false } } } }
    });
    @endif
    @if ($services->isNotEmpty())
    new Chart(document.getElementById('svcChart'), {
        type: 'bar',
        data: { labels: @json($services->pluck('service_name')), datasets: [{ data: @json($services->pluck('n')), backgroundColor: '#CBF45B', borderColor: navy, borderWidth: 1, borderRadius: 6 }] },
        options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef1f7' } }, y: { grid: { display: false } } } }
    });
    @endif
});
</script>
@endpush
