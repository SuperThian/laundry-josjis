@extends('layouts.admin')
@section('title', 'Audit Log')
@section('content')
<x-ui.page-header title="Audit Log" subtitle="Jejak tindakan penting: pesanan, pembayaran, refund, harga, pengguna, dan pengaturan." />
<form method="GET" class="mb-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-6">
    <input name="q" value="{{ request('q') }}" placeholder="Cari deskripsi…" class="input lg:col-span-2">
    <select name="action" class="input"><option value="">Semua modul</option>@foreach ($groups as $g)<option value="{{ $g }}" @selected(request('action') === $g)>{{ $g }}</option>@endforeach</select>
    <select name="user" class="input"><option value="">Semua petugas</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user') == $u->id)>{{ $u->name }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ request('from') }}" class="input" title="Dari tanggal"><input type="date" name="to" value="{{ request('to') }}" class="input" title="Sampai tanggal">
    <button class="btn-outline sm:col-span-2 lg:col-span-1"><i data-lucide="filter" class="size-4"></i>Terapkan</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>Waktu</th><th>Petugas</th><th>Aksi</th><th>Keterangan</th><th>IP</th></tr></thead>
        <tbody>
        @forelse ($logs as $l)
            <tr x-data="{ o: false }">
                <td class="whitespace-nowrap text-muted">{{ wib($l->created_at, 'd M Y, H.i.s') }}</td>
                <td>{{ $l->user?->name ?? 'Sistem/Pelanggan' }}</td>
                <td><x-ui.badge tone="blue">{{ $l->action }}</x-ui.badge></td>
                <td class="max-w-lg">{{ $l->description }}
                    @if ($l->properties)<button class="ml-1 text-xs font-semibold text-primary" @click="o = !o" x-text="o ? 'Sembunyikan' : 'Detail'"></button><pre x-show="o" x-cloak class="mt-1 overflow-x-auto rounded-lg bg-slate-50 p-2 text-[11px]">{{ json_encode($l->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>@endif</td>
                <td class="text-xs text-muted">{{ $l->ip }}</td>
            </tr>
        @empty
            <tr><td colspan="5"><x-ui.empty icon="history" title="Belum ada catatan" /></td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $logs->links() }}
</div>
@endsection
