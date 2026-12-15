<?php

namespace App\Http\Controllers\Site;

use App\Models\OperatingHour;

class Hours
{
    private const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu'];

    /** Jam operasional dari DB, hari berurutan dengan jam sama digabung. @return list<array{label:string,text:string,closed:bool}> */
    public static function rows(): array
    {
        $byDay = OperatingHour::all()->keyBy('day_of_week');
        $groups = [];
        foreach (self::DAYS as $dow => $name) {
            $h = $byDay[$dow] ?? null;
            $closed = $h ? (bool) $h->is_closed : false;
            $text = $closed ? 'Tutup' : str_replace(':', '.', substr($h->open_time ?? '08:00', 0, 5)).'–'.str_replace(':', '.', substr($h->close_time ?? '22:00', 0, 5)).' WIB';
            $last = count($groups) - 1;
            if ($last >= 0 && $groups[$last]['text'] === $text) {
                $groups[$last]['to'] = $name;
            } else {
                $groups[] = ['from' => $name, 'to' => $name, 'text' => $text, 'closed' => $closed];
            }
        }

        return array_map(fn ($g) => [
            'label' => $g['from'] === $g['to'] ? $g['from'] : $g['from'].'–'.$g['to'],
            'text' => $g['text'], 'closed' => $g['closed'],
        ], $groups);
    }
}
