@extends('layouts.admin')
@section('title', 'Kategori Layanan')
@section('content')
<x-ui.page-header title="Kategori Layanan" subtitle="Kelompok layanan yang tampil sebagai tab di katalog pelanggan.">
    <a href="{{ route('admin.categories.create') }}" class="btn-primary"><i data-lucide="plus" class="size-4"></i>Tambah kategori</a>
</x-ui.page-header>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>Urutan</th><th>Nama</th><th>Deskripsi</th><th>Layanan</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($categories as $c)
            <tr>
                <td class="w-16 text-muted">{{ $c->sort_order }}</td>
                <td class="font-semibold">{{ $c->name }}</td>
                <td class="max-w-md text-muted">{{ \Illuminate\Support\Str::limit($c->description, 90) }}</td>
                <td>{{ $c->services_count }}</td>
                <td><x-ui.badge :tone="$c->is_active ? 'green' : 'gray'">{{ $c->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge></td>
                <td class="whitespace-nowrap text-right">
                    <a href="{{ route('admin.categories.edit', $c) }}" class="btn-outline btn-sm"><i data-lucide="pencil" class="size-3.5"></i>Ubah</a>
                    <form class="inline" method="POST" action="{{ route('admin.categories.destroy', $c) }}" onsubmit="return confirm('Hapus kategori {{ $c->name }}?')">@csrf @method('DELETE')
                        <button class="btn-outline btn-sm text-red-600"><i data-lucide="trash-2" class="size-3.5"></i></button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-ui.empty icon="layers" title="Belum ada kategori" /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
