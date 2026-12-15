@php($active = ($sort[0] ?? null) === $col)
<th class="{{ $class ?? '' }}">
    <a href="{{ request()->fullUrlWithQuery(['sort' => $col, 'dir' => $active && $sort[1] === 'asc' ? 'desc' : 'asc', 'page' => null]) }}" class="inline-flex items-center gap-1 hover:text-primary {{ $active ? 'text-primary' : '' }}">
        {{ $label }}@if ($active)<i data-lucide="{{ $sort[1] === 'asc' ? 'arrow-up' : 'arrow-down' }}" class="size-3"></i>@endif
    </a>
</th>
