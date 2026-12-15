@extends('layouts.admin')
@section('title', 'Paket & Durasi')
@section('content')
<x-ui.page-header title="Paket & Durasi" subtitle="Kecepatan pengerjaan dan paket (layanan × kecepatan) yang bisa dipesan. Tutup sementara paket saat kapasitas penuh." />

<section class="card mb-5 overflow-hidden">
    <div class="flex items-center justify-between border-b border-line px-5 py-3"><h2 class="section-title">Pilihan kecepatan</h2>
        <button class="btn-outline btn-sm" x-data @click="$refs.newSpeed.classList.toggle('hidden')"><i data-lucide="plus" class="size-3.5"></i>Kecepatan baru</button></div>
    <form x-ref="newSpeed" method="POST" action="{{ route('admin.variants.speeds.store') }}" class="hidden grid-cols-2 items-end gap-3 border-b border-line bg-slate-50 px-5 py-4 md:grid-cols-5 [&:not(.hidden)]:grid">
        @csrf
        <x-form.field label="Nama"><input name="name" class="input" placeholder="Reguler 3 Hari" required></x-form.field>
        <x-form.field label="Jenis"><select name="kind" class="input"><option value="calendar">Durasi kalender</option><option value="same_day">Selesai hari yang sama</option></select></x-form.field>
        <x-form.field label="Durasi (jam)"><input name="duration_hours" type="number" min="1" class="input" required></x-form.field>
        <x-form.field label="Keterangan"><input name="description" class="input"></x-form.field>
        <button class="btn-primary">Tambah</button>
    </form>
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Nama</th><th>Jenis</th><th>Durasi (jam)</th><th>Keterangan</th><th>Batas kedatangan hari ini</th><th>Aktif</th><th></th></tr></thead>
            <tbody>
            @foreach ($speeds as $s)
                <tr>
                <form method="POST" action="{{ route('admin.variants.speeds.update', $s) }}" id="sp{{ $s->id }}">@csrf @method('PUT')</form>
                    <td><input form="sp{{ $s->id }}" name="name" value="{{ $s->name }}" class="input min-w-40 py-1.5"></td>
                    <td><select form="sp{{ $s->id }}" name="kind" class="input py-1.5"><option value="calendar" @selected($s->kind === 'calendar')>Kalender</option><option value="same_day" @selected($s->kind === 'same_day')>Hari yang sama</option></select></td>
                    <td><input form="sp{{ $s->id }}" name="duration_hours" type="number" min="1" value="{{ $s->duration_hours }}" class="input w-24 py-1.5"></td>
                    <td><input form="sp{{ $s->id }}" name="description" value="{{ $s->description }}" class="input min-w-48 py-1.5"></td>
                    <td class="text-muted">@if ($s->kind === 'same_day') pukul {{ $cutoffs[$s->id] ?? '-' }} WIB @else — @endif</td>
                    <td><input form="sp{{ $s->id }}" type="checkbox" name="is_active" value="1" class="rounded border-line text-primary" @checked($s->is_active)></td>
                    <td class="text-right"><button form="sp{{ $s->id }}" class="btn-outline btn-sm">Simpan</button></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <p class="border-t border-line px-5 py-3 text-xs text-muted">Paket same-day wajib selesai pada hari yang sama. Batas kedatangan = jam tutup − durasi − buffer ({{ \App\Models\Setting::int('deadline_buffer_minutes', 30) }} menit); diatur di menu Jam Operasional.</p>
</section>

<section class="card overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
        <h2 class="section-title">Paket per layanan</h2>
        <form method="GET"><select name="service" class="input w-64" onchange="this.form.submit()">
            @foreach ($services->groupBy('category.name') as $cat => $list)
                <optgroup label="{{ $cat }}">@foreach ($list as $sv)<option value="{{ $sv->id }}" @selected($selected?->id === $sv->id)>{{ $sv->name }}</option>@endforeach</optgroup>
            @endforeach</select></form>
    </div>
    @if ($selected)
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Kecepatan</th><th>Harga / {{ $selected->price_unit }}</th><th>Aktif</th><th>Default</th><th>Tutup sementara</th><th>Alasan</th><th></th></tr></thead>
            <tbody>
            @foreach ($speeds as $s)
                @php($v = $variants[$s->id] ?? null)
                <tr class="{{ $v ? '' : 'bg-slate-50/60' }}">
                    <td><p class="font-semibold">{{ $s->name }}</p><p class="text-xs text-muted">{{ $s->kind === 'same_day' ? 'Hari yang sama' : 'Durasi kalender' }}</p></td>
                    @if ($v)
                        <form method="POST" action="{{ route('admin.variants.update', $v) }}" id="v{{ $v->id }}">@csrf @method('PUT')</form>
                        <td><input form="v{{ $v->id }}" name="price" type="number" min="0" value="{{ $v->price }}" class="input w-32 py-1.5" @disabled(! auth()->user()->can('pricing.manage'))></td>
                        <td><input form="v{{ $v->id }}" type="checkbox" name="is_active" value="1" class="rounded border-line text-primary" @checked($v->is_active)></td>
                        <td><input form="v{{ $v->id }}" type="checkbox" name="is_default" value="1" class="rounded border-line text-primary" @checked($v->is_default)></td>
                        <td><label class="inline-flex items-center gap-2"><input form="v{{ $v->id }}" type="checkbox" name="is_closed" value="1" class="rounded border-line text-red-600" @checked($v->is_closed)><span class="text-xs {{ $v->is_closed ? 'font-semibold text-red-600' : 'text-muted' }}">{{ $v->is_closed ? 'Ditutup' : 'Buka' }}</span></label></td>
                        <td><input form="v{{ $v->id }}" name="closed_note" value="{{ $v->closed_note }}" class="input min-w-40 py-1.5" placeholder="mis. kapasitas penuh"></td>
                        <td class="whitespace-nowrap text-right">
                            <button form="v{{ $v->id }}" class="btn-primary btn-sm">Simpan</button>
                            <form class="inline" method="POST" action="{{ route('admin.variants.destroy', $v) }}" onsubmit="return confirm('Hapus paket ini?')">@csrf @method('DELETE')<button class="btn-outline btn-sm text-red-600" aria-label="Hapus"><i data-lucide="trash-2" class="size-3.5"></i></button></form>
                        </td>
                    @else
                        <form method="POST" action="{{ route('admin.variants.store') }}" id="n{{ $s->id }}">@csrf<input type="hidden" name="service_id" value="{{ $selected->id }}"><input type="hidden" name="speed_option_id" value="{{ $s->id }}"></form>
                        <td><input form="n{{ $s->id }}" name="price" type="number" min="0" class="input w-32 py-1.5" placeholder="Harga" required></td>
                        <td colspan="4" class="text-xs text-muted">Belum diaktifkan untuk layanan ini.</td>
                        <td class="text-right"><button form="n{{ $s->id }}" class="btn-accent btn-sm">Aktifkan</button></td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @else
        <x-ui.empty icon="timer" title="Belum ada layanan" />
    @endif
</section>
@endsection
