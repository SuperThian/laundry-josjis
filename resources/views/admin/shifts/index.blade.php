@extends('layouts.admin')
@section('title', 'Shift Kasir')
@section('content')
<x-ui.page-header title="Shift Kasir" subtitle="Shift 1 pukul 08.00–15.00, Shift 2 pukul 15.00–22.00 WIB." />

@if ($current)
<div class="mb-5 grid gap-4 lg:grid-cols-3">
    <div class="card card-pad lg:col-span-2">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2"><h2 class="section-title">Shift {{ $current->shift_no }} sedang berjalan</h2><span class="badge-green">Dibuka {{ wib($current->opened_at, 'd M, H.i') }}</span></div>
        @include('admin.shifts._summary', ['shift' => $current])
        <h3 class="mb-2 mt-5 text-sm font-bold">Pergerakan kas</h3>
        <div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Waktu</th><th>Jenis</th><th>Keterangan</th><th class="text-right">Nominal</th></tr></thead><tbody>
            @forelse ($movements as $m)<tr><td class="whitespace-nowrap text-xs">{{ wib($m->created_at, 'H.i') }}</td><td>{{ \App\Models\CashMovement::TYPE_LABELS[$m->type] ?? $m->type }}</td><td class="text-xs">{{ $m->description }}</td><td class="text-right font-semibold {{ in_array($m->type, ['out', 'refund']) ? 'text-red-600' : '' }}">{{ in_array($m->type, ['out', 'refund']) ? '-' : '+' }}{{ rupiah($m->amount) }}</td></tr>
            @empty<tr><td colspan="4" class="py-6 text-center text-sm text-muted">Belum ada pergerakan kas.</td></tr>@endforelse
        </tbody></table></div>
    </div>
    <div class="space-y-4">
        <form method="POST" action="{{ route('admin.shifts.movement', $current) }}" class="card card-pad space-y-3">@csrf
            <h2 class="section-title">Kas masuk / keluar</h2>
            <select name="type" class="input"><option value="in" @selected(old('type') === 'in')>Kas masuk</option><option value="out" @selected(old('type') === 'out')>Kas keluar</option></select>
            <input class="input" type="number" name="amount" min="1" placeholder="Nominal (Rp)" value="{{ old('amount') }}" required>
            <input class="input" name="description" placeholder="Keterangan (mis. beli deterjen)" maxlength="200" value="{{ old('description') }}" required>
            <button class="btn-outline w-full">Catat</button>
        </form>
        <form method="POST" action="{{ route('admin.shifts.close', $current) }}" class="card card-pad space-y-3" x-data="{ counted: '', expected: {{ $summary['expected_cash'] }} }" onsubmit="return confirm('Tutup shift sekarang? Setelah ditutup tidak dapat dibuka kembali.')">@csrf
            <h2 class="section-title">Tutup shift</h2>
            <div><label class="label">Uang tunai hasil hitung (Rp)</label><input class="input" type="number" name="counted_cash" min="0" x-model.number="counted" required></div>
            <p class="text-xs" x-show="counted !== ''">Selisih: <b :class="counted - expected === 0 ? 'text-emerald-700' : 'text-red-600'" x-text="(counted - expected > 0 ? '+' : '') + rupiah(counted - expected)"></b></p>
            <textarea class="input" name="note" rows="2" placeholder="Catatan (opsional)"></textarea>
            <button class="btn-primary w-full">Tutup shift</button>
        </form>
    </div>
</div>
@else
<form method="POST" action="{{ route('admin.shifts.open') }}" class="card card-pad mb-5 grid max-w-2xl gap-3 sm:grid-cols-3">@csrf
    <div class="sm:col-span-3"><h2 class="section-title">Buka shift</h2><p class="text-xs text-muted">Shift diperlukan untuk menerima pembayaran tunai dan refund tunai.</p></div>
    <x-form.field label="Shift"><select name="shift_no" class="input"><option value="1" @selected(old('shift_no', $suggested) == 1)>Shift 1 (08.00–15.00)</option><option value="2" @selected(old('shift_no', $suggested) == 2)>Shift 2 (15.00–22.00)</option></select></x-form.field>
    <x-form.field label="Saldo awal kas (Rp)" name="opening_cash" class="sm:col-span-2"><input class="input" type="number" name="opening_cash" min="0" value="{{ old('opening_cash', 0) }}" required></x-form.field>
    <div class="sm:col-span-3"><button class="btn-primary">Buka shift</button></div>
</form>
@endif

<div class="card overflow-hidden">
    <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-line p-4">
        <div><label class="label">Dari</label><input type="date" class="input" name="from" value="{{ $filters['from'] ?? '' }}"></div>
        <div><label class="label">Sampai</label><input type="date" class="input" name="to" value="{{ $filters['to'] ?? '' }}"></div>
        @if ($users->isNotEmpty())<div><label class="label">Kasir</label><select name="user" class="input"><option value="">Semua</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected(($filters['user'] ?? '') == $u->id)>{{ $u->name }}</option>@endforeach</select></div>@endif
        <button class="btn-primary btn-sm">Filter</button>
    </form>
    <div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Dibuka</th><th>Kasir</th><th>Shift</th><th class="text-right">Saldo awal</th><th class="text-right">Seharusnya</th><th class="text-right">Dihitung</th><th class="text-right">Selisih</th><th>Status</th><th></th></tr></thead><tbody>
        @forelse ($history as $s)
            <tr><td class="whitespace-nowrap text-xs">{{ wib($s->opened_at, 'd M Y, H.i') }}</td><td>{{ $s->user->name }}</td><td>{{ $s->shift_no }}</td><td class="text-right">{{ rupiah($s->opening_cash) }}</td>
                <td class="text-right">{{ $s->status === 'closed' ? rupiah($s->expected_cash) : '-' }}</td><td class="text-right">{{ $s->status === 'closed' ? rupiah($s->closing_cash) : '-' }}</td>
                <td class="text-right font-semibold {{ $s->status === 'closed' && $s->difference != 0 ? 'text-red-600' : '' }}">{{ $s->status === 'closed' ? rupiah($s->difference) : '-' }}</td>
                <td><x-ui.badge :tone="$s->status === 'open' ? 'green' : 'gray'">{{ $s->status === 'open' ? 'Berjalan' : 'Ditutup' }}</x-ui.badge></td>
                <td class="text-right"><a class="btn-ghost btn-sm" href="{{ route('admin.shifts.show', $s) }}">Rekap</a></td></tr>
        @empty<tr><td colspan="9"><x-ui.empty icon="clock" title="Belum ada riwayat shift" class="py-8" /></td></tr>@endforelse
    </tbody></table></div>{{ $history->links() }}
</div>
@endsection
