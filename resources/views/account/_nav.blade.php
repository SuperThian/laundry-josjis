<nav class="mb-5 flex gap-2 text-sm">
    <a href="{{ route('account.orders.index') }}" class="{{ request()->routeIs('account.orders.*') ? 'btn-primary' : 'btn-outline' }} btn-sm">Pesanan saya</a>
    <a href="{{ route('account.profile') }}" class="{{ request()->routeIs('account.profile') ? 'btn-primary' : 'btn-outline' }} btn-sm">Profil & password</a>
</nav>
