<?php

namespace App\Http\Controllers\Admin\Ops;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/** Dasar controller operasional back office. */
abstract class OpsController extends Controller
{
    /** Pemeriksaan ulang izin di controller (selain middleware rute). */
    protected function allow(string $permission): void
    {
        abort_unless(auth()->user()?->can($permission), 403, 'Anda tidak memiliki izin untuk tindakan ini.');
    }

    protected function trackingUrl(Order $o): string
    {
        return Route::has('tracking.show') ? route('tracking.show', $o->tracking_token) : url('/lacak/'.$o->tracking_token);
    }

    /** @return array{0:string,1:string} [kolom, arah] dari whitelist. */
    protected function sort(Request $r, array $allowed, string $default, string $dir = 'desc'): array
    {
        $col = in_array($r->query('sort'), $allowed, true) ? $r->query('sort') : $default;
        $d = $r->query('sort') ? ($r->query('dir') === 'asc' ? 'asc' : 'desc') : $dir;

        return [$col, $d];
    }

    /** Rentang tanggal dari query from/to (Y-m-d). */
    protected function range(Request $r, ?string $defaultFrom = null, ?string $defaultTo = null): array
    {
        $parse = function (?string $v, ?string $fallback) {
            try {
                return $v ? Carbon::createFromFormat('Y-m-d', $v)->startOfDay() : ($fallback ? Carbon::parse($fallback)->startOfDay() : null);
            } catch (\Throwable) {
                return $fallback ? Carbon::parse($fallback)->startOfDay() : null;
            }
        };

        return [$parse($r->query('from'), $defaultFrom), $parse($r->query('to'), $defaultTo)];
    }

    protected function like(string $term): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], trim($term)).'%';
    }
}
