@props(['name', 'fallback' => null, 'eager' => false])
{{-- Visual layanan: prioritas WebP transparan di public/images/laundry (set-02), lalu SVG lokal (public/img/illus). Tidak render apa pun bila tidak ada. --}}
@php
    // slug layanan / nama visual -> berkas WebP (tiap layanan memakai gambar sesuai jenisnya)
    $map = [
        'cuci-saja' => 'deterjen', 'kering-saja' => 'handuk', 'cuci-kering' => 'keranjang-cucian', 'cuci-kering-lipat' => 'handuk',
        'cuci-kering-setrika' => 'setrika', 'setrika-saja' => 'setrika', 'kebaya-bordirpayet' => 'kebaya-bordir',
        'towels' => 'handuk', 'towels-detergent' => 'handuk', 'basket' => 'keranjang-cucian', 'iron' => 'setrika', 'detergent' => 'deterjen',
        'hanger' => 'jas',
    ];
    $webp = collect([$name, $fallback])->filter()->map(fn ($n) => $map[$n] ?? $n)->first(fn ($n) => file_exists(public_path("images/laundry/{$n}.webp")));
    $svg = $webp ? null : collect([$name, $fallback])->filter()->first(fn ($n) => file_exists(public_path("img/illus/{$n}.svg")));
    $dim = $webp ? @getimagesize(public_path("images/laundry/{$webp}.webp")) : null;
@endphp
@if ($webp)
    <img src="{{ asset("images/laundry/{$webp}.webp") }}" alt="" width="{{ $dim[0] ?? 300 }}" height="{{ $dim[1] ?? 300 }}" decoding="async" @if(!$eager) loading="lazy" @endif {{ $attributes->class(['select-none object-contain']) }} draggable="false">
@elseif ($svg)
    <img src="{{ asset("img/illus/{$svg}.svg") }}" alt="" width="240" height="240" decoding="async" @if(!$eager) loading="lazy" @endif {{ $attributes->class(['select-none object-contain']) }} draggable="false">
@endif
