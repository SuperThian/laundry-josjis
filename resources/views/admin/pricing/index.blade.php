@extends('layouts.admin')
@section('title', 'Harga & Add-on')
@section('content')
<x-ui.page-header title="Harga & Add-on" subtitle="Perubahan harga hanya berlaku untuk transaksi baru; transaksi lama memakai harga snapshot." />

<form method="POST" action="{{ route('admin.pricing.prices') }}" class="space-y-5">
    @csrf @method('PUT')
    @foreach ($categories as $cat)
        <section class="card overflow-hidden">
            <div class="border-b border-line px-5 py-3"><h2 class="section-title">{{ $cat->name }}</h2></div>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Layanan</th>@foreach ($speeds as $sp)<th>{{ $sp->name }}</th>@endforeach</tr></thead>
                    <tbody>
                    @forelse ($cat->services as $svc)
                        @php($by = $svc->variants->keyBy('speed_option_id'))
                        <tr><td class="font-semibold">{{ $svc->name }}<span class="block text-[11px] font-normal text-muted">per {{ $svc->price_unit }}</span></td>
                            @foreach ($speeds as $sp)
                                <td>@if ($v = $by[$sp->id] ?? null)
                                    <div class="relative"><span class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-muted">Rp</span>
                                    <input type="number" min="0" name="prices[{{ $v->id }}]" value="{{ $v->price }}" class="input w-32 py-1.5 pl-8 {{ $v->is_active ? '' : 'opacity-50' }}"></div>
                                @else<span class="text-xs text-muted">—</span>@endif</td>
                            @endforeach</tr>
                    @empty
                        <tr><td colspan="{{ $speeds->count() + 1 }}" class="text-muted">Belum ada layanan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
    <div class="sticky bottom-4 flex justify-end"><button class="btn-primary shadow-lg"><i data-lucide="check" class="size-4"></i>Simpan semua harga</button></div>
</form>

<section class="card mt-6 overflow-hidden" x-data="{ edit: null, creating: false }">
    <div class="flex items-center justify-between border-b border-line px-5 py-3"><h2 class="section-title">Add-on</h2>
        <button class="btn-outline btn-sm" @click="creating = !creating; edit = null"><i data-lucide="plus" class="size-3.5"></i>Add-on baru</button></div>

    <form x-show="creating" x-cloak method="POST" action="{{ route('admin.pricing.addons.store') }}" class="space-y-3 border-b border-line bg-slate-50 px-5 py-4">
        @csrf
        <div class="grid gap-3 md:grid-cols-5">
            <x-form.field label="Nama" class="md:col-span-2"><input name="name" class="input" required></x-form.field>
            <x-form.field label="Satuan"><select name="unit" class="input"><option value="order">per order</option><option value="kg">per kg</option><option value="pcs">per pcs</option></select></x-form.field>
            <x-form.field label="Harga (Rp)"><input name="price" type="number" min="0" value="0" class="input" required></x-form.field>
            <x-form.field label="Tipe"><select name="group" class="input"><option value="">Checkbox</option><option value="scent">Pewangi (dropdown)</option></select></x-form.field>
        </div>
        <x-form.field label="Kompatibel dengan layanan">
            <div class="flex max-h-32 flex-wrap gap-x-4 gap-y-1 overflow-y-auto rounded-xl border border-line bg-white p-3">@foreach ($services as $svc)<label class="flex items-center gap-1.5 text-xs"><input type="checkbox" name="services[]" value="{{ $svc->id }}" class="rounded border-line text-primary">{{ $svc->name }}</label>@endforeach</div></x-form.field>
        <button class="btn-primary btn-sm">Simpan add-on</button>
    </form>

    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Add-on</th><th>Harga</th><th>Tipe</th><th>Layanan kompatibel</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach ($addons as $a)
                <tr>
                    <td class="font-semibold">{{ $a->name }}<span class="block text-[11px] font-normal text-muted">{{ $a->description }}</span></td>
                    <td>{{ $a->price ? rupiah($a->price).$a->unit_label : 'Gratis' }}</td>
                    <td>{{ $a->group === 'scent' ? 'Pewangi' : 'Opsional' }}</td>
                    <td class="max-w-xs text-xs text-muted">{{ $a->services->pluck('name')->take(4)->implode(', ') }}{{ $a->services->count() > 4 ? ' +'.($a->services->count() - 4).' lainnya' : '' }}</td>
                    <td><x-ui.badge :tone="$a->is_active ? 'green' : 'gray'">{{ $a->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge></td>
                    <td class="whitespace-nowrap text-right"><button class="btn-outline btn-sm" @click="edit = edit === {{ $a->id }} ? null : {{ $a->id }}; creating = false"><i data-lucide="pencil" class="size-3.5"></i>Ubah</button></td>
                </tr>
                <tr x-show="edit === {{ $a->id }}" x-cloak class="bg-slate-50"><td colspan="6">
                    <form method="POST" action="{{ route('admin.pricing.addons.update', $a) }}" class="space-y-3 py-2">
                        @csrf @method('PUT')
                        <div class="grid gap-3 md:grid-cols-5">
                            <x-form.field label="Nama" class="md:col-span-2"><input name="name" value="{{ $a->name }}" class="input" required></x-form.field>
                            <x-form.field label="Satuan"><select name="unit" class="input">@foreach (['order' => 'per order', 'kg' => 'per kg', 'pcs' => 'per pcs'] as $k => $l)<option value="{{ $k }}" @selected($a->unit === $k)>{{ $l }}</option>@endforeach</select></x-form.field>
                            <x-form.field label="Harga (Rp)"><input name="price" type="number" min="0" value="{{ $a->price }}" class="input" required></x-form.field>
                            <x-form.field label="Tipe"><select name="group" class="input"><option value="">Checkbox</option><option value="scent" @selected($a->group === 'scent')>Pewangi (dropdown)</option></select></x-form.field>
                        </div>
                        <x-form.field label="Deskripsi"><input name="description" value="{{ $a->description }}" class="input"></x-form.field>
                        <x-form.field label="Kompatibel dengan layanan">
                            <div class="flex max-h-32 flex-wrap gap-x-4 gap-y-1 overflow-y-auto rounded-xl border border-line bg-white p-3">@foreach ($services as $svc)<label class="flex items-center gap-1.5 text-xs"><input type="checkbox" name="services[]" value="{{ $svc->id }}" class="rounded border-line text-primary" @checked($a->services->contains('id', $svc->id))>{{ $svc->name }}</label>@endforeach</div></x-form.field>
                        <div class="flex items-center gap-4"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="rounded border-line text-primary" @checked($a->is_active)>Aktif</label>
                            <button class="btn-primary btn-sm">Simpan</button></div>
                    </form>
                    <form method="POST" action="{{ route('admin.pricing.addons.destroy', $a) }}" onsubmit="return confirm('Hapus add-on ini?')" class="pb-2">@csrf @method('DELETE')<button class="text-xs font-semibold text-red-600">Hapus add-on</button></form>
                </td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
