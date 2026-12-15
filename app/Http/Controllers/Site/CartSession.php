<?php

namespace App\Http\Controllers\Site;

use App\Models\ServiceVariant;
use App\Services\PricingService;
use App\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/** Keranjang di session: satu baris per paket (variant), baris identik digabung. */
class CartSession
{
    public static function lines(): array
    {
        return array_values(array_filter((array) session('cart', []), fn ($l) => is_array($l) && ! empty($l['variant_id'])));
    }

    public static function put(array $lines): void
    {
        session(['cart' => array_values($lines)]);
    }

    public static function add(int $variantId, string $qty, array $addons): void
    {
        $lines = self::lines();
        foreach ($lines as &$l) {
            if ((int) $l['variant_id'] === $variantId) {
                $l['qty'] = bcadd(PricingService::normQty($l['qty']), $qty, 2);
                foreach ($addons as $id => $q) {
                    $l['addons'][$id] = max((int) ($l['addons'][$id] ?? 0), (int) $q);
                }
                self::put($lines);

                return;
            }
        }
        unset($l);
        $lines[] = ['variant_id' => $variantId, 'qty' => $qty, 'addons' => $addons];
        self::put($lines);
    }

    public static function clear(): void
    {
        session()->forget(['cart', 'booking_arrival']);
    }

    /** Buang paket yang sudah nonaktif. */
    public static function sanitize(): array
    {
        $lines = self::lines();
        $active = ServiceVariant::whereIn('id', array_column($lines, 'variant_id'))->where('is_active', true)
            ->whereHas('service', fn ($q) => $q->where('is_active', true))->pluck('id')->all();
        $clean = array_values(array_filter($lines, fn ($l) => in_array((int) $l['variant_id'], $active, true)));
        if (count($clean) !== count($lines)) {
            self::put($clean);
        }

        return $clean;
    }

    /** @return array{items:list<array>,totals:array,warning:?string} */
    public static function quote(): array
    {
        $lines = self::sanitize();
        if (! $lines) {
            return ['items' => [], 'totals' => ['subtotal' => 0, 'addons_total' => 0, 'total' => 0], 'warning' => null];
        }
        $pricing = app(PricingService::class);
        $warning = null;
        try {
            $items = $pricing->quote($lines);
        } catch (ValidationException) {
            // Add-on tidak lagi tersedia: lepas add-on dari seluruh baris.
            $lines = array_map(fn ($l) => ['addons' => []] + $l, $lines);
            self::put($lines);
            $items = $pricing->quote($lines);
            $warning = 'Beberapa add-on tidak tersedia lagi dan telah dilepas dari keranjang.';
        }

        return ['items' => $items, 'totals' => PricingService::totals($items), 'warning' => $warning];
    }

    public static function arrival(): ?Carbon
    {
        $a = session('booking_arrival');
        if (! is_array($a) || empty($a['date']) || empty($a['time'])) {
            return null;
        }

        return self::parse($a['date'], $a['time']);
    }

    public static function parse(?string $date, ?string $time): ?Carbon
    {
        try {
            return Carbon::createFromFormat('Y-m-d H:i', trim((string) $date).' '.trim((string) $time), config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }

    /** Pesan galat bila tanggal di luar rentang booking, atau null. */
    public static function dateError(Carbon $arrival): ?string
    {
        $max = (int) \App\Models\Setting::int('booking_max_days_ahead', 14);
        if ($arrival->copy()->startOfDay()->gt(now()->addDays($max)->startOfDay())) {
            return 'Tanggal kedatangan maksimal '.$max.' hari dari hari ini.';
        }
        if ($arrival->copy()->startOfDay()->lt(now()->startOfDay())) {
            return 'Tanggal kedatangan tidak boleh sebelum hari ini.';
        }

        return null;
    }

    /** Ketersediaan tiap item keranjang pada waktu kedatangan: [variant_id => ['available','reason']]. */
    public static function availability(array $items, ?Carbon $arrival): array
    {
        $out = [];
        if (! $arrival) {
            return $out;
        }
        $schedule = app(ScheduleService::class);
        foreach ($items as $it) {
            $out[$it['variant']->id] = $schedule->check($it['variant'], $arrival);
        }

        return $out;
    }
}
