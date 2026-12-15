@props(['service'])
{{-- Ilustrasi per layanan dipilih dari slug layanan di database; fallback per kategori. --}}
<x-art :name="$service->slug" :fallback="optional($service->category)->slug === 'premium-garment-care' ? 'hanger' : 'towels'" {{ $attributes }} />
