@extends('layouts.admin')
@section('title', 'Pelanggan')
@section('content')
<x-ui.page-header title="Pelanggan" subtitle="Pelanggan tamu dan terdaftar. Pelanggan Umum untuk walk-in tanpa identitas tidak ditampilkan.">
    <a href="{{ route('admin.customers.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="size-4"></i>Tambah pelanggan</a>
</x-ui.page-header>
<form method="GET" class="card card-pad mb-4 flex flex-wrap items-end gap-3"><div class="min-w-[220px] flex-1"><label class="label">Cari</label><input class="input" name="q" value="{{ $term }}" placeholder="Nama, HP, atau email"></div>
    <button class="btn-primary btn-sm"><i data-lucide="search" class="size-4"></i>Cari</button>@if ($term !== '')<a href="{{ route('admin.customers.index') }}" class="btn-ghost btn-sm">Reset</a>@endif</form>
<div class="card overflow-hidden"><div class="overflow-x-auto"><table class="tbl">
    <thead><tr>@include('admin.orders._th', ['col' => 'name', 'label' => 'Nama'])<th>Kontak</th><th>Akun</th>@include('admin.orders._th', ['col' => 'orders_n', 'label' => 'Pesanan', 'class' => 'text-right'])@include('admin.orders._th', ['col' => 'spend', 'label' => 'Total belanja', 'class' => 'text-right'])<th></th></tr></thead>
    <tbody>
    @forelse ($customers as $c)
        <tr><td><a class="font-semibold text-primary hover:underline" href="{{ route('admin.customers.show', $c) }}">{{ $c->name }}</a></td>
            <td class="text-xs">{{ $c->phone ?: '-' }}<p class="text-muted">{{ $c->email }}</p></td>
            <td>@if ($c->user_id)<x-ui.badge tone="green">Terdaftar</x-ui.badge>@else<x-ui.badge>Tamu</x-ui.badge>@endif</td>
            <td class="text-right">{{ $c->orders_n }}</td><td class="text-right font-semibold">{{ rupiah($c->spend) }}</td>
            <td class="text-right"><a class="btn-ghost btn-sm" href="{{ route('admin.customers.edit', $c) }}">Ubah</a></td></tr>
    @empty<tr><td colspan="6"><x-ui.empty icon="users" title="Belum ada pelanggan" text="Pelanggan tercatat otomatis saat ada booking atau transaksi dengan identitas." /></td></tr>@endforelse
    </tbody></table></div>{{ $customers->links() }}</div>
@endsection
