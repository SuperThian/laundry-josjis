<?php

if (! function_exists('rupiah')) {
    function rupiah(int|float|string|null $n): string
    {
        return 'Rp'.number_format((float) $n, 0, ',', '.');
    }
}

if (! function_exists('qty_fmt')) {
    /** 5.70 => "5,7"; 8.00 => "8" */
    function qty_fmt(int|float|string|null $n): string
    {
        $s = rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');

        return $s === '' ? '0' : $s;
    }
}

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return \App\Models\Setting::get($key, $default);
    }
}

if (! function_exists('wib')) {
    function wib(?\Carbon\CarbonInterface $d, string $fmt = 'd M Y, H.i'): string
    {
        return $d ? $d->timezone('Asia/Jakarta')->translatedFormat($fmt).' WIB' : '-';
    }
}
