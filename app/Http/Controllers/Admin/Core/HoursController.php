<?php

namespace App\Http\Controllers\Admin\Core;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\OperatingHour;
use App\Models\Setting;
use App\Models\SpeedOption;
use App\Services\ScheduleService;
use Illuminate\Http\Request;

class HoursController extends Controller
{
    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu'];

    public function index(ScheduleService $schedule)
    {
        $hours = OperatingHour::all()->keyBy('day_of_week');
        $sameDay = SpeedOption::where('kind', 'same_day')->where('is_active', true)->orderBy('duration_hours', 'desc')->get();

        return view('admin.hours.index', [
            'days' => self::DAYS, 'hours' => $hours, 'sameDay' => $sameDay, 'schedule' => $schedule,
            's' => fn (string $k, $d) => Setting::get($k, $d),
        ]);
    }

    public function update(Request $r)
    {
        $d = $r->validate([
            'hours' => ['required', 'array'],
            'hours.*.open_time' => ['required', 'date_format:H:i'],
            'hours.*.close_time' => ['required', 'date_format:H:i', 'after:hours.*.open_time'],
            'booking_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:480'],
            'deadline_buffer_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'near_deadline_minutes' => ['required', 'integer', 'min:15', 'max:1440'],
            'slot_interval_minutes' => ['required', 'integer', 'in:15,30,60'],
            'booking_max_days_ahead' => ['required', 'integer', 'min:1', 'max:60'],
            'shift_1_start' => ['required', 'date_format:H:i'], 'shift_1_end' => ['required', 'date_format:H:i'],
            'shift_2_start' => ['required', 'date_format:H:i'], 'shift_2_end' => ['required', 'date_format:H:i'],
        ], ['hours.*.close_time.after' => 'Jam tutup harus setelah jam buka.']);

        foreach (self::DAYS as $day => $label) {
            $row = $d['hours'][$day] ?? null;
            if ($row) {
                OperatingHour::updateOrCreate(['day_of_week' => $day], [
                    'open_time' => $row['open_time'].':00', 'close_time' => $row['close_time'].':00',
                    'is_closed' => (bool) ($r->input("hours.$day.is_closed")),
                ]);
            }
        }
        foreach (['booking_tolerance_minutes', 'deadline_buffer_minutes', 'near_deadline_minutes', 'slot_interval_minutes', 'booking_max_days_ahead', 'shift_1_start', 'shift_1_end', 'shift_2_start', 'shift_2_end'] as $k) {
            Setting::put($k, $d[$k]);
        }
        Setting::put('auto_confirm_bookings', $r->boolean('auto_confirm_bookings'));
        Setting::put('auto_no_show', $r->boolean('auto_no_show'));
        ActivityLog::record('hours.updated', null, 'Jam operasional & aturan booking diperbarui');

        return back()->with('success', 'Jam operasional dan aturan booking disimpan.');
    }
}
