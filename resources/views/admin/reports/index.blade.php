@extends('layouts.admin')
@section('title', 'Laporan')
@section('content')
<x-ui.page-header title="Laporan" :subtitle="$from->translatedFormat('d M Y').' – '.$to->translatedFormat('d M Y')" />

<form method="GET" class="card card-pad mb-4 flex flex-wrap items-end gap-3">
    <div><label class="label">Dari</label><input type="date" name="from" class="input" value="{{ $from->format('Y-m-d') }}"></div>
    <div><label class="label">Sampai</label><input type="date" name="to" class="input" value="{{ $to->format('Y-m-d') }}"></div>
    <div><label class="label">Kelompok</label><select name="group" class="input">@foreach ($groups as $k => $g)<option value="{{ $k }}" @selected($group === $k)>{{ $g[1] }}</option>@endforeach</select></div>
    <button class="btn-primary btn-sm"><i data-lucide="filter" class="size-4"></i>Terapkan</button>
    <div class="ml-auto flex gap-1.5 text-xs">
        <a class="btn-outline btn-sm" href="{{ route('admin.reports.index', ['from' => today()->toDateString(), 'to' => today()->toDateString(), 'group' => $group]) }}">Hari ini</a>
        <a class="btn-outline btn-sm" href="{{ route('admin.reports.index', ['from' => today()->subDays(6)->toDateString(), 'to' => today()->toDateString(), 'group' => $group]) }}">7 hari</a>
        <a class="btn-outline btn-sm" href="{{ route('admin.reports.index', ['from' => now()->startOfMonth()->toDateString(), 'to' => today()->toDateString(), 'group' => $group]) }}">Bulan ini</a>
    </div>
</form>

<div class="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    <div class="card card-pad"><p class="text-xs text-muted">Pendapatan bersih (uang nyata)</p><p class="mt-1 text-xl font-extrabold text-emerald-700">{{ rupiah($net) }}</p><p class="text-[11px] text-muted">Kotor {{ rupiah($figures['real']) }} − refund {{ rupiah($figures['refunded']) }}</p></div>
    <div class="card card-pad"><p class="text-xs text-muted">Transaksi</p><p class="mt-1 text-xl font-extrabold">{{ $figures['txCount'] }}</p><p class="text-[11px] text-muted">Batal {{ $figures['cancel'] }} · No Show {{ $figures['noShow'] }}</p></div>
    <div class="card card-pad"><p class="text-xs text-muted">Pembayaran pending</p><p class="mt-1 text-xl font-extrabold">{{ rupiah($figures['pending']->total) }}</p><p class="text-[11px] text-muted">{{ $figures['pending']->n }} pembayaran menunggu</p></div>
    <div class="card card-pad"><p class="text-xs text-muted">Estimasi booking (belum datang)</p><p class="mt-1 text-xl font-extrabold">{{ rupiah($figures['estimate']->total) }}</p><p class="text-[11px] text-muted">{{ $figures['estimate']->n }} booking, bukan pendapatan</p></div>
    <div class="card card-pad border-amber-200 bg-amber-50/50 sm:col-span-2 xl:col-span-4"><p class="text-xs text-amber-800">Transaksi Midtrans Sandbox (bukan uang sungguhan, tidak masuk pendapatan)</p><p class="mt-1 text-lg font-extrabold text-amber-700">{{ rupiah($figures['sandbox']->total) }} <span class="text-sm font-semibold">· {{ $figures['sandbox']->n }} transaksi</span></p></div>
</div>

<div class="card card-pad mb-4"><div class="mb-3 flex items-center justify-between"><h2 class="section-title">Pendapatan {{ strtolower($groups[$group][1]) }}</h2></div>
    @if (count($chart['labels']))<div class="h-64"><canvas id="rev"></canvas></div>@else<x-ui.empty icon="chart-column" title="Belum ada pendapatan" text="Tidak ada pembayaran nyata pada rentang ini." class="py-8" />@endif</div>

<div class="space-y-4">
@foreach ($datasets as $key => $set)
    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 px-5 pt-4"><div><h2 class="section-title">{{ $set['title'] }}</h2>@if ($set['note'])<p class="text-[11px] text-muted">{{ $set['note'] }}</p>@endif</div>
            <a class="btn-outline btn-sm" href="{{ route('admin.reports.index', array_merge(request()->query(), ['export' => 'csv', 'report' => $key])) }}"><i data-lucide="download" class="size-4"></i>CSV</a></div>
        <div class="overflow-x-auto"><table class="tbl mt-3"><thead><tr>@foreach ($set['cols'] as [$label, $type])<th class="{{ $type === 'text' ? '' : 'text-right' }}">{{ $label }}</th>@endforeach</tr></thead><tbody>
            @forelse ($set['rows'] as $row)<tr>@foreach ($row as $i => $v)@php($type = $set['cols'][$i][1])<td class="{{ $type === 'text' ? '' : 'text-right' }}">@if ($v === null)-@elseif ($type === 'money'){{ rupiah($v) }}@else{{ $v }}@endif</td>@endforeach</tr>
            @empty<tr><td colspan="{{ count($set['cols']) }}" class="py-6 text-center text-sm text-muted">Tidak ada data pada rentang ini.</td></tr>@endforelse
        </tbody></table></div>
    </div>
@endforeach
</div>
@endsection
@push('scripts')
@if (count($chart['labels']))
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('rev'); if (!el || !window.Chart) return;
    new Chart(el, { type: '{{ count($chart['labels']) > 1 ? 'line' : 'bar' }}', data: { labels: @js($chart['labels']), datasets: [{ label: 'Pendapatan bersih', data: @js($chart['values']), borderColor: '#1746d1', backgroundColor: 'rgba(23,70,209,.12)', fill: true, tension: .3 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { callback: v => rupiah(v) } } } } });
});
</script>
@endif
@endpush
