@extends('layouts.admin')
@section('title', 'Rekap Shift')
@section('content')
<x-ui.page-header :title="'Rekap Shift '.$shift->shift_no" :subtitle="$shift->user->name.' · '.wib($shift->opened_at, 'd M Y, H.i').($shift->closed_at ? ' s.d. '.wib($shift->closed_at, 'H.i') : ' (berjalan)')">
    <button class="btn-primary btn-sm" onclick="window.print()"><i data-lucide="printer" class="size-4"></i>Cetak</button>
    <a href="{{ route('admin.shifts.index') }}" class="btn-outline btn-sm">Kembali</a>
</x-ui.page-header>
<div class="grid gap-4 lg:grid-cols-2">
    <div class="card card-pad"><h2 class="section-title mb-3">Ringkasan kas</h2>@include('admin.shifts._summary')@if ($shift->note)<p class="mt-3 text-xs"><span class="font-semibold">Catatan:</span> {{ $shift->note }}</p>@endif</div>
    <div class="card card-pad"><h2 class="section-title mb-3">Pembayaran diterima</h2>
        <table class="tbl"><thead><tr><th>Pesanan</th><th>Metode</th><th class="text-right">Nominal</th></tr></thead><tbody>
            @forelse ($payments as $p)<tr><td>{{ $p->order->order_no }}</td><td>{{ $p->method_label }}</td><td class="text-right">{{ rupiah($p->amount) }}</td></tr>@empty<tr><td colspan="3" class="py-4 text-center text-xs text-muted">Belum ada pembayaran.</td></tr>@endforelse
        </tbody></table></div>
    <div class="card card-pad lg:col-span-2"><h2 class="section-title mb-3">Pergerakan kas</h2>
        <table class="tbl"><thead><tr><th>Waktu</th><th>Jenis</th><th>Keterangan</th><th>Oleh</th><th class="text-right">Nominal</th></tr></thead><tbody>
            @forelse ($movements as $m)<tr><td class="whitespace-nowrap text-xs">{{ wib($m->created_at, 'H.i') }}</td><td>{{ \App\Models\CashMovement::TYPE_LABELS[$m->type] ?? $m->type }}</td><td class="text-xs">{{ $m->description }}</td><td class="text-xs">{{ $m->user?->name }}</td><td class="text-right">{{ in_array($m->type, ['out', 'refund']) ? '-' : '+' }}{{ rupiah($m->amount) }}</td></tr>@empty<tr><td colspan="5" class="py-4 text-center text-xs text-muted">Tidak ada pergerakan.</td></tr>@endforelse
        </tbody></table></div>
</div>
@endsection
