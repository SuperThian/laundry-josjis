@extends('layouts.admin')
@section('title', $service->exists ? 'Ubah Layanan' : 'Tambah Layanan')
@section('content')
@php($stepOptions = ['inspect' => 'Inspeksi & Pretreat', 'wash' => 'Cuci', 'special_wash' => 'Cuci Khusus', 'dry' => 'Kering', 'iron' => 'Setrika', 'finish' => 'Finishing', 'fold' => 'Lipat', 'qc' => 'Quality Control', 'packing' => 'Packing', 'custom' => 'Lainnya'])
<x-ui.page-header :title="$service->exists ? 'Ubah Layanan: '.$service->name : 'Tambah Layanan'">
    <a href="{{ route('admin.services.index') }}" class="btn-outline"><i data-lucide="arrow-left" class="size-4"></i>Kembali</a>
</x-ui.page-header>
<form method="POST" enctype="multipart/form-data" action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}"
      x-data="{ unit: '{{ old('price_unit', $service->price_unit) }}', steps: @js(array_values($steps)) , add() { this.steps.push({code: 'custom', name: ''}) }, pick(i) { const o = @js($stepOptions); if (o[this.steps[i].code] && this.steps[i].code !== 'custom') this.steps[i].name = o[this.steps[i].code]; } }"
      class="grid gap-4 lg:grid-cols-3">
    @csrf @if ($service->exists) @method('PUT') @endif
    <div class="space-y-4 lg:col-span-2">
        <section class="card card-pad space-y-4">
            <h2 class="section-title">Informasi layanan</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.field label="Kategori" name="service_category_id" required>
                    <select id="service_category_id" name="service_category_id" class="input">@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('service_category_id', $service->service_category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></x-form.field>
                <x-form.field label="Nama layanan" name="name" required><input id="name" name="name" class="input" value="{{ old('name', $service->name) }}" required></x-form.field>
            </div>
            <x-form.field label="Deskripsi" name="description"><textarea id="description" name="description" rows="3" class="input">{{ old('description', $service->description) }}</textarea></x-form.field>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.field label="Jenis pengerjaan" name="work_type" hint="Contoh: wash_dry_iron, garment_care."><input id="work_type" name="work_type" class="input" value="{{ old('work_type', $service->work_type) }}"></x-form.field>
                <x-form.field label="Foto layanan" name="image" hint="JPG/PNG/WebP, maks 2 MB."><input id="image" type="file" name="image" accept="image/*" class="input"></x-form.field>
            </div>
            @if ($service->image_url)<img src="{{ $service->image_url }}" alt="Foto {{ $service->name }}" class="h-24 rounded-xl object-cover">@endif
        </section>

        <section class="card card-pad space-y-4">
            <h2 class="section-title">Harga & aturan</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-form.field label="Satuan harga" name="price_unit"><select id="price_unit" name="price_unit" class="input" x-model="unit"><option value="kg">Per kilogram (kg)</option><option value="pcs">Per potong (pcs)</option></select></x-form.field>
                <x-form.field label="Minimum pembayaran" name="min_qty" hint="Kosongkan bila tanpa minimum."><input x-bind:disabled="unit !== 'kg'" id="min_qty" type="number" step="0.01" min="0" name="min_qty" class="input" value="{{ old('min_qty', $service->min_qty) }}"></x-form.field>
                <x-form.field label="Pembulatan berat (kg)" name="rounding_step" hint="0 = berat aktual tanpa pembulatan."><input x-bind:disabled="unit !== 'kg'" id="rounding_step" type="number" step="0.01" min="0" name="rounding_step" class="input" value="{{ old('rounding_step', $service->rounding_step) }}"></x-form.field>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-form.field label="Batas jam penerimaan" name="accepts_until" hint="Kosong = sepanjang jam operasional."><input id="accepts_until" type="time" name="accepts_until" class="input" value="{{ old('accepts_until', $service->accepts_until ? substr($service->accepts_until, 0, 5) : '') }}"></x-form.field>
                <x-form.field label="Urutan tampil" name="sort_order"><input id="sort_order" type="number" min="0" name="sort_order" class="input" value="{{ old('sort_order', $service->sort_order) }}"></x-form.field>
                <label class="flex items-center gap-2 pt-6 text-sm font-medium"><input type="checkbox" name="is_active" value="1" class="rounded border-line text-primary" @checked(old('is_active', $service->is_active))>Aktif di website & kasir</label>
            </div>
        </section>

        <section class="card card-pad">
            <div class="mb-3 flex items-center justify-between"><div><h2 class="section-title">Tahapan produksi</h2><p class="text-xs text-muted">Hanya tahapan ini yang tampil pada produksi. Gunakan "Quality Control" dan "Packing" agar status pesanan terbaca benar.</p></div>
                <button type="button" class="btn-outline btn-sm" @click="add()"><i data-lucide="plus" class="size-3.5"></i>Tahap</button></div>
            <div class="space-y-2">
                <template x-for="(s, i) in steps" :key="i">
                    <div class="flex items-center gap-2">
                        <span class="w-6 text-center text-xs font-bold text-muted" x-text="i + 1"></span>
                        <select :name="`steps[${i}][code]`" class="input w-48" x-model="s.code" @change="pick(i)">@foreach ($stepOptions as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                        <input :name="`steps[${i}][name]`" x-model="s.name" class="input" placeholder="Nama tahap">
                        <button type="button" class="btn-outline btn-sm text-red-600" @click="steps.splice(i, 1)" aria-label="Hapus tahap"><i data-lucide="trash-2" class="size-3.5"></i></button>
                    </div>
                </template>
                <p x-show="!steps.length" class="text-sm text-muted">Belum ada tahapan. Pesanan akan langsung berstatus siap diambil setelah produksi dimulai.</p>
            </div>
        </section>
    </div>

    <aside class="space-y-4">
        <section class="card card-pad">
            <h2 class="section-title">Add-on kompatibel</h2>
            <p class="mb-3 text-xs text-muted">Add-on hanya tampil pada layanan yang dicentang.</p>
            <div class="space-y-2">
                @php($selected = old('addons', $service->addons->pluck('id')->all()))
                @foreach ($addons as $a)
                    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="addons[]" value="{{ $a->id }}" class="mt-0.5 rounded border-line text-primary" @checked(in_array($a->id, $selected))>
                        <span>{{ $a->name }} <span class="text-xs text-muted">· {{ $a->price ? rupiah($a->price).$a->unit_label : 'Gratis' }}</span></span></label>
                @endforeach
            </div>
        </section>
        <div class="flex gap-2"><button class="btn-primary flex-1">Simpan layanan</button></div>
        @if ($service->exists)<a href="{{ route('admin.variants.index', ['service' => $service->id]) }}" class="btn-outline w-full"><i data-lucide="timer" class="size-4"></i>Atur paket & durasi</a>@endif
    </aside>
</form>
@endsection
