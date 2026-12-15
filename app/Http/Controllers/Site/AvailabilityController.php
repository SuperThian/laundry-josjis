<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Setting;
use App\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function slots(Request $r, ScheduleService $schedule)
    {
        $date = $this->date((string) $r->query('date'));
        if (! $date) {
            return response()->json(['open' => false, 'reason' => 'Tanggal tidak valid.', 'slots' => []]);
        }
        $max = Setting::int('booking_max_days_ahead', 14);
        if ($date->lt(now()->startOfDay())) {
            return response()->json(['open' => false, 'reason' => 'Tanggal sudah lewat.', 'slots' => []]);
        }
        if ($date->gt(now()->addDays($max)->startOfDay())) {
            return response()->json(['open' => false, 'reason' => 'Booking maksimal '.$max.' hari ke depan.', 'slots' => []]);
        }
        if (! $schedule->hoursFor($date)) {
            return response()->json(['open' => false, 'reason' => 'Outlet tutup pada hari tersebut.', 'slots' => []]);
        }
        $slots = $schedule->slots($date);

        return response()->json([
            'open' => $slots !== [],
            'reason' => $slots === [] ? 'Tidak ada slot tersisa pada hari ini. Silakan pilih tanggal lain.' : null,
            'slots' => $slots,
        ]);
    }

    public function check(Request $r, ScheduleService $schedule)
    {
        $service = Service::active()->with(['variants' => fn ($q) => $q->where('is_active', true)->with('speed', 'service')])->find((int) $r->query('service_id'));
        if (! $service) {
            return response()->json(['variants' => []], 404);
        }
        $arrival = CartSession::parse($r->query('date'), $r->query('time'));
        $err = $arrival ? CartSession::dateError($arrival) : null;

        return response()->json(['variants' => $service->variants->map(function ($v) use ($schedule, $arrival, $err) {
            if (! $arrival) {
                $res = $schedule->check($v, now()->setTime(12, 0), true, false);
                // Tanpa jadwal: hanya status penutupan manual yang relevan.
                $res = $v->is_closed ? $res : ['available' => true, 'reason' => null];
            } else {
                $res = $err ? ['available' => false, 'reason' => $err] : $schedule->check($v, $arrival);
            }

            return ['id' => $v->id, 'available' => $res['available'], 'reason' => $res['reason']];
        })->values()]);
    }

    private function date(string $s): ?Carbon
    {
        $d = CartSession::parse($s, '00:00');

        return $d?->startOfDay();
    }
}
