<?php

namespace App\Http\Controllers\Admin\Core;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $r)
    {
        $q = ActivityLog::with('user')->latest('id');
        if ($a = $r->query('action')) {
            $q->where('action', 'like', $a.'%');
        }
        if ($u = $r->query('user')) {
            $q->where('user_id', $u);
        }
        if ($s = trim((string) $r->query('q'))) {
            $q->where('description', 'like', "%{$s}%");
        }
        if ($f = $r->query('from')) {
            $q->whereDate('created_at', '>=', $f);
        }
        if ($t = $r->query('to')) {
            $q->whereDate('created_at', '<=', $t);
        }

        return view('admin.audit.index', [
            'logs' => $q->paginate(30)->withQueryString(),
            'users' => User::role(['super_admin', 'admin'])->orderBy('name')->get(['id', 'name']),
            'groups' => ActivityLog::query()->selectRaw("SUBSTRING_INDEX(action, '.', 1) as g")->distinct()->orderBy('g')->pluck('g'),
        ]);
    }
}
