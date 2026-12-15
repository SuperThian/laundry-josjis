@extends('layouts.public')
@section('title', 'Halaman tidak ditemukan')
@section('content')
<div class="mx-auto max-w-md px-4 py-20 text-center">
    <p class="text-6xl font-extrabold text-primary">404</p>
    <h1 class="mt-3 text-xl font-extrabold">Halaman tidak ditemukan</h1>
    <p class="mt-2 text-sm text-muted">Tautan yang Anda buka tidak tersedia atau sudah dipindahkan.</p>
    <div class="mt-6 flex justify-center gap-2"><a href="{{ url('/') }}" class="btn-primary">Ke beranda</a><a href="{{ url('/lacak') }}" class="btn-outline">Lacak pesanan</a></div>
</div>
@endsection
