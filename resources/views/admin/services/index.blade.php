@extends('layouts.admin')
@section('title', 'Layanan Laundry')
@section('content')
<x-ui.page-header title="Layanan Laundry" subtitle="Katalog layanan, satuan harga, tahapan produksi, dan add-on yang kompatibel.">
    <a href="{{ route('admin.services.create') }}" class="btn-primary"><i data-lucide="plus" class="size-4"></i>Tambah layanan</a>
</x-ui.page-header>
<form method="GET" class="mb-3 flex flex-wrap gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama layanan…" class="input max-w-60">
    <select name="category" class="input w-auto" onchange="this.form.submit()"><option value="">Semua kategori</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select>
    <select name="status" class="input w-auto" onchange="this.form.submit()"><option value="">Semua status</option><option value="active" @selected(request('status') === 'active')>Aktif</option><option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option></select>
    <button class="btn-outline"><i data-lucide="search" class="size-4"></i>Cari</button>
</form>
<div class="card overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>Layanan</th><th>Kategori</th><th>Satuan</th><th>Minimum</th><th>Paket</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($services as $s)
            <tr>
                <td><div class="flex items-center gap-3">
                    @if ($s->image_url)<img src="{{ $s->image_url }}" alt="" class="size-9 rounded-lg object-cover">@else<span class="grid size-9 place-items-center rounded-lg bg-primary-50 text-primary"><i data-lucide="shirt" class="size-4"></i></span>@endif
                    <div><p class="font-semibold">{{ $s->name }}</p><p class="text-xs text-muted">{{ $s->work_type }}</p></div></div></td>
                <td>{{ $s->category->name }}</td>
                <td>per {{ $s->price_unit }}</td>
                <td>{{ $s->min_qty ? qty_fmt($s->min_qty).' '.$s->price_unit : '—' }}</td>
                <td><a href="{{ route('admin.variants.index', ['service' => $s->id]) }}" class="font-semibold text-primary">{{ $s->variants_count }} paket</a></td>
                <td><x-ui.badge :tone="$s->is_active ? 'green' : 'gray'">{{ $s->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge></td>
                <td class="whitespace-nowrap text-right">
                    <a href="{{ route('admin.services.edit', $s) }}" class="btn-outline btn-sm"><i data-lucide="pencil" class="size-3.5"></i>Ubah</a>
                    <form class="inline" method="POST" action="{{ route('admin.services.destroy', $s) }}" onsubmit="return confirm('Hapus layanan {{ $s->name }}? Layanan yang pernah dipesan hanya dinonaktifkan.')">@csrf @method('DELETE')
                        <button class="btn-outline btn-sm text-red-600" aria-label="Hapus"><i data-lucide="trash-2" class="size-3.5"></i></button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><x-ui.empty icon="shirt" title="Layanan tidak ditemukan" text="Ubah filter atau tambahkan layanan baru." /></td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $services->links() }}
</div>
@endsection
