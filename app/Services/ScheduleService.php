<?php

namespace App\Services;

use App\Models\OperatingHour;
use App\Models\ServiceVariant;
use App\Models\Setting;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Jam operasional, slot kedatangan, ketersediaan paket & perhitungan deadline.
 */
class ScheduleService
{
    private ?array $cache = null;

    /** @return array{0:Carbon,1:Carbon}|null [buka, tutup] pada tanggal tsb; null jika libur. */
    public function hoursFor(CarbonInterface $date): ?array
    {
        $this->cache ??= OperatingHour::query()->get()->keyBy('day_of_week')->all();
        $row = $this->cache[$date->dayOfWeek] ?? null;
        $open = $row?->open_time ?? '08:00:00';
        $close = $row?->close_time ?? '22:00:00';
        if ($row && $row->is_closed) {
            return null;
        }
        $d = Carbon::instance($date)->startOfDay();

        return [$d->copy()->setTimeFromTimeString($open), $d->copy()->setTimeFromTimeString($close)];
    }

    public function bufferMinutes(): int
    {
        return Setting::int('deadline_buffer_minutes', 30);
    }

    public function toleranceMinutes(): int
    {
        return Setting::int('booking_tolerance_minutes', 60);
    }

    public function isOpenAt(CarbonInterface $at): bool
    {
        $h = $this->hoursFor($at);

        return $h && $at->gte($h[0]) && $at->lt($h[1]);
    }

    /** Slot jam kedatangan untuk suatu tanggal (hanya dalam jam operasional). @return list<string> HH:MM */
    public function slots(CarbonInterface $date, bool $skipPast = true): array
    {
        $h = $this->hoursFor($date);
        if (! $h) {
            return [];
        }
        $step = max(10, Setting::int('slot_interval_minutes', 30));
        $out = [];
        for ($t = $h[0]->copy(); $t->lt($h[1]); $t->addMinutes($step)) {
            if ($skipPast && $t->lt(now())) {
                continue;
            }
            $out[] = $t->format('H:i');
        }

        return $out;
    }

    /** Waktu kedatangan paling lambat agar paket same-day masih bisa selesai (termasuk buffer). */
    public function latestArrivalSameDay(CarbonInterface $date, int $durationHours): ?Carbon
    {
        $h = $this->hoursFor($date);

        return $h ? $h[1]->copy()->subHours($durationHours)->subMinutes($this->bufferMinutes()) : null;
    }

    /**
     * Cek ketersediaan sebuah paket untuk waktu kedatangan tertentu.
     *
     * @return array{available:bool,reason:?string}
     */
    public function check(ServiceVariant $v, CarbonInterface $arrival, bool $allowPast = false, bool $ignoreClosed = false): array
    {
        $v->loadMissing('service', 'speed');
        $svc = $v->service;
        $speed = $v->speed;
        $no = fn (string $r) => ['available' => false, 'reason' => $r];

        if (! $v->is_active || ! $svc->is_active || ! $speed->is_active) {
            return $no('Paket tidak tersedia.');
        }
        if ($v->is_closed && ! $ignoreClosed) {
            return $no('Ditutup sementara karena kapasitas produksi penuh'.($v->closed_note ? ' ('.$v->closed_note.')' : '').'.');
        }
        $h = $this->hoursFor($arrival);
        if (! $h) {
            return $no('Outlet tutup pada hari tersebut.');
        }
        if ($arrival->lt($h[0]) || $arrival->gte($h[1])) {
            return $no('Di luar jam operasional ('.$h[0]->format('H.i').'–'.$h[1]->format('H.i').' WIB).');
        }
        if (! $allowPast && $arrival->lt(now()->subMinutes($this->toleranceMinutes()))) {
            return $no('Waktu kedatangan sudah lewat.');
        }
        if ($svc->accepts_until && $arrival->format('H:i:s') > $svc->accepts_until) {
            return $no('Layanan ini hanya diterima sampai pukul '.substr($svc->accepts_until, 0, 5).' WIB.');
        }
        if ($speed->kind === 'same_day') {
            $latest = $this->latestArrivalSameDay($arrival, $speed->duration_hours);
            if (! $latest || $arrival->gt($latest)) {
                return $no($speed->name.' harus diterima paling lambat pukul '.($latest?->format('H.i') ?? '-').' WIB agar selesai hari ini.');
            }
        }

        return ['available' => true, 'reason' => null];
    }

    /**
     * Deadline aktual dari waktu persetujuan invoice.
     *
     * @return array{deadline:Carbon,feasible:bool}
     */
    public function deadline(string $kind, int $durationHours, CarbonInterface $from): array
    {
        $raw = Carbon::instance($from)->addHours($durationHours);
        $h = $this->hoursFor($raw);

        if ($kind === 'same_day') {
            $close = $this->hoursFor($from)[1] ?? null;

            return ['deadline' => $raw, 'feasible' => $close !== null && $raw->lte($close)];
        }

        // Durasi kalender: sesuaikan estimasi dengan jam operasional.
        $guard = 0;
        while (! $h && $guard++ < 8) {
            $raw = $raw->copy()->addDay()->startOfDay();
            $h = $this->hoursFor($raw);
            if ($h) {
                $raw = $h[0]->copy();
            }
        }
        if ($h) {
            if ($raw->lt($h[0])) {
                $raw = $h[0]->copy();
            } elseif ($raw->gt($h[1])) {
                $raw = $h[1]->copy();
            }
        }

        return ['deadline' => $raw, 'feasible' => true];
    }
}
