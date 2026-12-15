@extends('layouts.public')
@section('title', 'Sesi kedaluwarsa')
@section('content')
<div class="mx-auto max-w-md px-4 py-20 text-center">
    <p class="text-6xl font-extrabold text-primary">419</p>
    <h1 class="mt-3 text-xl font-extrabold">Sesi kedaluwarsa</h1>
    <p class="mt-2 text-sm text-muted">Halaman sudah terlalu lama terbuka. Muat ulang halaman lalu coba lagi.</p>
    <div class="mt-6 flex justify-center gap-2"><a href="{{ url('/') }}" class="btn-primary">Ke beranda</a><a href="{{ url('/lacak') }}" class="btn-outline">Lacak pesanan</a></div>
</div>
@endsection
