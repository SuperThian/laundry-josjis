<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Back office hanya untuk Super Admin & Admin yang aktif. */
class EnsureStaff
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        abort_unless($u && $u->is_active && $u->isStaff(), 403, 'Akses ditolak.');

        return $next($request);
    }
}
