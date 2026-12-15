<nav class="mb-5 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('account.orders.index') }}" class="{{ request()->routeIs('account.orders.*') ? 'btn-primary' : 'btn-outline' }} btn-sm min-h-11">Pesanan saya</a>
    <a href="{{ route('account.profile') }}" class="{{ request()->routeIs('account.profile') ? 'btn-primary' : 'btn-outline' }} btn-sm min-h-11">Profil & password</a>
</nav>
