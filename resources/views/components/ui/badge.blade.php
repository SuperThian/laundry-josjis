@props(['tone' => 'gray'])
<span {{ $attributes->class(['badge-'.$tone]) }}>{{ $slot }}</span>
