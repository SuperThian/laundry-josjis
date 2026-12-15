<?php

namespace App\Http\Controllers\Site;

use Illuminate\Support\Str;

/** Penyamaran data pribadi untuk halaman publik. */
class Mask
{
    public static function name(?string $n): string
    {
        return collect(preg_split('/\s+/', trim((string) $n), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($w) => mb_substr($w, 0, 1).str_repeat('*', max(1, min(4, mb_strlen($w) - 1))))->implode(' ') ?: '-';
    }

    public static function phone(?string $p): string
    {
        $d = preg_replace('/\D/', '', (string) $p);

        return $d === '' ? '-' : str_repeat('•', max(0, strlen($d) - 3)).substr($d, -3);
    }

    public static function email(?string $e): string
    {
        if (! $e || ! str_contains($e, '@')) {
            return '-';
        }
        [$u, $d] = explode('@', $e, 2);

        return Str::substr($u, 0, 1).'***@'.$d;
    }
}
