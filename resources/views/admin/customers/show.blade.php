@extends('layouts.admin')
@section('title', $customer->name)
@section('content')
<x-ui.page-header :title="$customer->name" :subtitle="$customer->is_generic ? 'Pelanggan umum untuk transaksi tanpa identitas' : 'Profil pelanggan'">
    <a href="{{ route('admin.customers.index') }}" class="btn-outline btn-sm">Daftar</a>
    @unless ($customer->is_generic)
        <a href="{{ route('admin.customers.edit', $customer) }}" class="btn-outline btn-sm">Ubah</a>
        @if ($stats->n === 0 && ! $orders->total() && ! $customer->user_id)
            <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}" onsubmit="return confirm('Hapus pelanggan ini?')">@csrf @method('DELETE')<button class="btn-danger btn-sm">Hapus</button></form>
        @endif
    @endunless
</x-ui.page-header>
<div class="grid gap-4 lg:grid-cols-3">
    <div class="card card-pad space-y-2 text-sm">
        <p><span class="text-muted">HP:</span> {{ $customer->phone ?: '-' }}</p><p><span class="text-muted">Email:</span> {{ $customer->email ?: '-' }}</p>
        <p><span class="text-muted">Akun:</span> @if ($customer->user) <x-ui.badge tone="green">Terdaftar</x-ui.badge> {{ $customer->user->email }} @else <x-ui.badge>Tamu (tanpa akun)</x-ui.badge> @endif</p>
        @if ($customer->notes)<p><span class="text-muted">Catatan:</span> {{ $customer->notes }}</p>@endif
        <div class="grid grid-cols-2 gap-3 border-t border-line pt-3"><div><p class="text-xs text-muted">Pesanan</p><p class="text-lg font-extrabold">{{ $stats->n }}</p></div><div><p class="text-xs text-muted">Total belanja</p><p class="text-lg font-extrabold">{{ rupiah($stats->spend) }}</p></div></div>
    </div>
    <div class="card overflow-hidden lg:col-span-2"><h2 class="section-title px-5 pt-4">Riwayat pesanan</h2><div class="overflow-x-auto"><table class="tbl mt-3">
        <thead><tr><th>Pesanan</th><th>Status</th><th>Pembayaran</th><th class="text-right">Total</th><th>Tanggal</th></tr></thead><tbody>
        @forelse ($orders as $o)<tr><td><a class="font-semibold text-primary hover:underline" href="{{ route('admin.orders.show', $o) }}">{{ $o->order_no }}</a></td><td><x-ui.order-status :status="$o->status" /></td><td><x-ui.payment-status :status="$o->payment_status" /></td><td class="text-right">{{ rupiah($o->total ?: $o->estimated_total) }}</td><td class="text-xs text-muted">{{ wib($o->created_at, 'd M Y') }}</td></tr>
        @empty<tr><td colspan="5"><x-ui.empty icon="receipt-text" title="Belum ada pesanan" class="py-8" /></td></tr>@endforelse
        </tbody></table></div>{{ $orders->links() }}</div>
</div>
@endsection
