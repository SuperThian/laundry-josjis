@extends('layouts.admin')
@section('title', 'Jam Operasional')
@section('content')
<x-ui.page-header title="Jam Operasional & Aturan Booking" subtitle="Jam kedatangan, batas paket same-day, buffer, toleransi booking, dan shift kasir." />
<form method="POST" action="{{ route('admin.hours.update') }}" class="grid gap-4 xl:grid-cols-3">
    @csrf @method('PUT')
    <section class="card card-pad xl:col-span-2">
        <h2 class="section-title mb-3">Jam buka per hari</h2>
        <div class="space-y-2">
            @foreach ($days as $d => $label)
                @php($h = $hours[$d] ?? null)
                <div class="grid grid-cols-[5rem_1fr_1fr_auto] items-center gap-3" x-data="{ closed: {{ old("hours.$d.is_closed", $h?->is_closed) ? 'true' : 'false' }} }">
                    <span class="text-sm font-semibold">{{ $label }}</span>
                    <input type="time" name="hours[{{ $d }}][open_time]" value="{{ old("hours.$d.open_time", substr($h?->open_time ?? '08:00', 0, 5)) }}" class="input py-1.5" :disabled="closed">
                    <input type="time" name="hours[{{ $d }}][close_time]" value="{{ old("hours.$d.close_time", substr($h?->close_time ?? '22:00', 0, 5)) }}" class="input py-1.5" :disabled="closed">
                    <label class="flex items-center gap-1.5 text-xs"><input type="checkbox" name="hours[{{ $d }}][is_closed]" value="1" x-model="closed" class="rounded border-line text-red-600">Libur</label>
                </div>
                @error("hours.$d.close_time")<p class="error">{{ $label }}: {{ $message }}</p>@enderror
            @endforeach
        </div>
        <p class="mt-3 text-xs text-muted">Hari libur tidak menyediakan jadwal kedatangan. Hari yang diberi tanda libur tetap menyimpan jam terakhir yang diisi.</p>
    </section>

    <section class="card card-pad space-y-3">
        <h2 class="section-title">Aturan booking</h2>
        <x-form.field label="Toleransi keterlambatan (menit)" name="booking_tolerance_minutes" hint="Setelah lewat toleransi, booking dapat ditandai No Show."><input type="number" min="0" name="booking_tolerance_minutes" class="input" value="{{ old('booking_tolerance_minutes', $s('booking_tolerance_minutes', 60)) }}"></x-form.field>
        <x-form.field label="Buffer deadline (menit)" name="deadline_buffer_minutes" hint="Pengaman untuk paket same-day (jam tutup − durasi − buffer)."><input type="number" min="0" name="deadline_buffer_minutes" class="input" value="{{ old('deadline_buffer_minutes', $s('deadline_buffer_minutes', 30)) }}"></x-form.field>
        <x-form.field label="Peringatan 'mendekati deadline' (menit)" name="near_deadline_minutes"><input type="number" min="15" name="near_deadline_minutes" class="input" value="{{ old('near_deadline_minutes', $s('near_deadline_minutes', 120)) }}"></x-form.field>
        <div class="grid grid-cols-2 gap-3">
            <x-form.field label="Interval slot (menit)" name="slot_interval_minutes"><select name="slot_interval_minutes" class="input">@foreach ([15, 30, 60] as $m)<option value="{{ $m }}" @selected((int) old('slot_interval_minutes', $s('slot_interval_minutes', 30)) === $m)>{{ $m }}</option>@endforeach</select></x-form.field>
            <x-form.field label="Booking maks. (hari ke depan)" name="booking_max_days_ahead"><input type="number" min="1" max="60" name="booking_max_days_ahead" class="input" value="{{ old('booking_max_days_ahead', $s('booking_max_days_ahead', 14)) }}"></x-form.field>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="auto_confirm_bookings" value="1" class="rounded border-line text-primary" @checked(old('auto_confirm_bookings', $s('auto_confirm_bookings', 0)))>Konfirmasi booking website otomatis</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="auto_no_show" value="1" class="rounded border-line text-primary" @checked(old('auto_no_show', $s('auto_no_show', 1)))>Tandai No Show otomatis setelah toleransi</label>
    </section>

    <section class="card card-pad xl:col-span-2">
        <h2 class="section-title mb-3">Shift kasir</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ([1, 2] as $n)
                <div class="rounded-xl border border-line p-3"><p class="mb-2 text-sm font-semibold">Shift {{ $n }}</p>
                    <div class="grid grid-cols-2 gap-3">
                        <x-form.field label="Mulai"><input type="time" name="shift_{{ $n }}_start" class="input" value="{{ old("shift_{$n}_start", $s("shift_{$n}_start", $n === 1 ? '08:00' : '15:00')) }}"></x-form.field>
                        <x-form.field label="Selesai"><input type="time" name="shift_{{ $n }}_end" class="input" value="{{ old("shift_{$n}_end", $s("shift_{$n}_end", $n === 1 ? '15:00' : '22:00')) }}"></x-form.field>
                    </div></div>
            @endforeach
        </div>
    </section>

    <section class="card card-pad">
        <h2 class="section-title mb-2">Batas kedatangan paket same-day</h2>
        <p class="mb-3 text-xs text-muted">Dihitung otomatis dari jam tutup hari ini, durasi paket, dan buffer.</p>
        @forelse ($sameDay as $sp)
            <div class="flex items-center justify-between border-b border-line/70 py-2 text-sm last:border-0"><span>{{ $sp->name }}</span><span class="font-bold">{{ $schedule->latestArrivalSameDay(now(), $sp->duration_hours)?->format('H.i') ?? 'Libur' }} WIB</span></div>
        @empty
            <p class="text-sm text-muted">Tidak ada paket same-day aktif.</p>
        @endforelse
        <p class="mt-2 text-[11px] text-muted">Simpan perubahan untuk memperbarui perhitungan.</p>
    </section>
    <div class="xl:col-span-3 flex justify-end"><button class="btn-primary"><i data-lucide="check" class="size-4"></i>Simpan pengaturan</button></div>
</form>
@endsection
