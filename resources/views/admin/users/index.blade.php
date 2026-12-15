@extends('layouts.admin')
@section('title', 'Manajemen Pengguna')
@section('content')
<x-ui.page-header title="Manajemen Pengguna" subtitle="Akun staf dan pelanggan. Hanya Super Admin yang dapat mengelola.">
    <a href="{{ route('admin.users.create') }}" class="btn-primary"><i data-lucide="plus" class="size-4"></i>Tambah pengguna</a>
</x-ui.page-header>
<form class="mb-3 flex flex-wrap gap-2" method="GET">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama, email, HP…" class="input max-w-64">
    <select name="role" class="input w-auto" onchange="this.form.submit()">
        <option value="staff" @selected($role === 'staff')>Staf (Super Admin & Admin)</option>
        @foreach ($roleLabels as $k => $l)<option value="{{ $k }}" @selected($role === $k)>{{ $l }}</option>@endforeach
        <option value="all" @selected($role === 'all')>Semua</option>
    </select>
    <button class="btn-outline"><i data-lucide="search" class="size-4"></i>Cari</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>Nama</th><th>Email</th><th>HP</th><th>Peran</th><th>Login terakhir</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($users as $u)
            <tr>
                <td class="font-semibold">{{ $u->name }} @if ($u->is(auth()->user()))<span class="text-xs font-normal text-muted">(Anda)</span>@endif</td>
                <td>{{ $u->email }}</td><td>{{ $u->phone ?: '—' }}</td>
                <td><x-ui.badge :tone="$u->hasRole('super_admin') ? 'blue' : ($u->hasRole('admin') ? 'lime' : 'gray')">{{ $roleLabels[$u->roles->first()?->name] ?? '—' }}</x-ui.badge></td>
                <td class="text-muted">{{ $u->last_login_at ? wib($u->last_login_at, 'd M Y, H.i') : 'Belum pernah' }}</td>
                <td><x-ui.badge :tone="$u->is_active ? 'green' : 'red'">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge></td>
                <td class="text-right"><a href="{{ route('admin.users.edit', $u) }}" class="btn-outline btn-sm"><i data-lucide="pencil" class="size-3.5"></i>Ubah</a></td>
            </tr>
        @empty
            <tr><td colspan="7"><x-ui.empty icon="users" title="Pengguna tidak ditemukan" /></td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $users->links() }}
</div>
@endsection
