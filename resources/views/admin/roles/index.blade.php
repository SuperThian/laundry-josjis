@extends('layouts.admin')
@section('title', 'Role & Permission')
@section('content')
<x-ui.page-header title="Role & Permission" subtitle="Atur apa saja yang boleh dilakukan Admin. Super Admin selalu memiliki akses penuh.">
    <span class="text-xs text-muted">{{ $adminUsers }} akun Admin terdampak</span>
</x-ui.page-header>
<div class="mb-4 grid gap-3 md:grid-cols-3">
    @foreach ([['Super Admin', 'Akses penuh back office, pengguna, role, harga, laporan keuangan, refund, dan audit log.', 'blue'], ['Admin', 'Operasional harian. Dapat dikonfigurasi di bawah.', 'lime'], ['Customer', 'Booking, profil, riwayat dan pembayaran milik sendiri. Tidak memiliki akses back office.', 'gray']] as [$n, $d, $t])
        <div class="card card-pad"><x-ui.badge :tone="$t">{{ $n }}</x-ui.badge><p class="mt-2 text-sm text-muted">{{ $d }}</p></div>
    @endforeach
</div>
<form method="POST" action="{{ route('admin.roles.update') }}" x-data="{ all(g, v) { $root.querySelectorAll(`[data-g='${g}']:not(:disabled)`).forEach(c => c.checked = v) } }">
    @csrf @method('PUT')
    <div class="grid gap-4 lg:grid-cols-2">
        @foreach ($groups as $group => $perms)
            <section class="card card-pad">
                <div class="mb-3 flex items-center justify-between"><h2 class="section-title">{{ $group }}</h2>
                    <span class="text-xs"><button type="button" class="font-semibold text-primary" @click="all('{{ $group }}', true)">Pilih semua</button> · <button type="button" class="text-muted" @click="all('{{ $group }}', false)">Kosongkan</button></span></div>
                <div class="space-y-2.5">
                    @foreach ($perms as $key => $label)
                        @php($locked = in_array($key, $superOnly))
                        <label class="flex items-start gap-2.5 text-sm {{ $locked ? 'opacity-60' : '' }}">
                            <input type="checkbox" name="permissions[]" value="{{ $key }}" data-g="{{ $group }}" class="mt-0.5 rounded border-line text-primary" @checked(! $locked && in_array($key, $granted)) @disabled($locked)>
                            <span>{{ $label }}@if ($locked)<span class="ml-1 inline-flex items-center gap-1 text-[11px] font-semibold text-muted"><i data-lucide="shield" class="size-3"></i>Khusus Super Admin</span>@endif<span class="block font-mono text-[10px] text-muted">{{ $key }}</span></span>
                        </label>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
    <div class="sticky bottom-4 mt-4 flex justify-end"><button class="btn-primary shadow-lg"><i data-lucide="check" class="size-4"></i>Simpan permission Admin</button></div>
</form>
@endsection
