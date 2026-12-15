@extends('layouts.admin')
@section('title', $category->exists ? 'Ubah Kategori' : 'Tambah Kategori')
@section('content')
<x-ui.page-header :title="$category->exists ? 'Ubah Kategori' : 'Tambah Kategori'">
    <a href="{{ route('admin.categories.index') }}" class="btn-outline"><i data-lucide="arrow-left" class="size-4"></i>Kembali</a>
</x-ui.page-header>
<form method="POST" class="card card-pad max-w-2xl space-y-4" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
    @csrf @if ($category->exists) @method('PUT') @endif
    <x-form.field label="Nama kategori" name="name" required><input id="name" name="name" class="input" value="{{ old('name', $category->name) }}" required></x-form.field>
    <x-form.field label="Deskripsi" name="description" hint="Tampil di katalog pelanggan."><textarea id="description" name="description" rows="3" class="input">{{ old('description', $category->description) }}</textarea></x-form.field>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-form.field label="Urutan tampil" name="sort_order"><input id="sort_order" type="number" min="0" name="sort_order" class="input" value="{{ old('sort_order', $category->sort_order) }}"></x-form.field>
        <label class="flex items-center gap-2 pt-6 text-sm font-medium"><input type="checkbox" name="is_active" value="1" class="rounded border-line text-primary" @checked(old('is_active', $category->is_active))>Aktif di website</label>
    </div>
    <div class="flex gap-2"><button class="btn-primary">Simpan</button><a href="{{ route('admin.categories.index') }}" class="btn-outline">Batal</a></div>
</form>
@endsection
