@props(['dark' => false])
<span {{ $attributes->class(['inline-flex items-center gap-2 whitespace-nowrap font-extrabold tracking-tight']) }}>
    <svg width="30" height="30" viewBox="0 0 32 32" fill="none" aria-hidden="true">
        <rect width="32" height="32" rx="9" fill="#1746D1"/>
        <path d="M16 6c3.6 4.2 6.4 7.4 6.4 11a6.4 6.4 0 1 1-12.8 0C9.6 13.4 12.4 10.2 16 6Z" fill="#CBF45B"/>
        <path d="M12.8 18.2a3.3 3.3 0 0 0 3 3" stroke="#1746D1" stroke-width="1.8" stroke-linecap="round"/>
    </svg>
    <span class="{{ $dark ? 'text-white' : 'text-navy' }} text-lg leading-none">Laundry <span class="{{ $dark ? 'text-accent' : 'text-primary' }}">Josjis</span></span>
</span>
