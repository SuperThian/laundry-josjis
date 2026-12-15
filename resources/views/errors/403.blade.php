@extends('layouts.public')
@section('title', 'Akses ditolak')
@section('content')
<div class="mx-auto max-w-md px-4 py-20 text-center">
    <p class="text-6xl font-extrabold text-primary">403</p>
    <h1 class="mt-3 text-xl font-extrabold">Akses ditolak</h1>
    <p class="mt-2 text-sm text-muted">Anda tidak memiliki izin untuk membuka halaman ini.</p>
    <div class="mt-6 flex justify-center gap-2"><a href="{{ url('/') }}" class="btn-primary">Ke beranda</a><a href="{{ url('/lacak') }}" class="btn-outline">Lacak pesanan</a></div>
</div>
@endsection
