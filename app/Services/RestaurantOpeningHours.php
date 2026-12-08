<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reads the restaurant's opening hours from the existing `settings` table, e.g.
 * {"monday":{"open":"16:00","close":"22:30","closed":false}, ... "sunday":{...}}
 *
 * Works with either layout:
 *   - a column called `opening_hours` on the settings table, or
 *   - key/value rows where the key is `opening_hours` and the value is the JSON.
 */
class RestaurantOpeningHours
{
    private const DAYS = [
        'sunday' => 0, 'monday' => 1, 'tuesday' => 2, 'wednesday' => 3,
        'thursday' => 4, 'friday' => 5, 'saturday' => 6,
    ];

    private ?array $cache = null;

    /** @return array<int, array{is_open: bool, open_time: string, close_time: string}> keyed by 0 (Sunday) .. 6 */
    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $raw   = $this->raw();
        $hours = [];

        foreach (self::DAYS as $name => $dow) {
            $d      = $raw[$name] ?? null;
            $open   = is_array($d) ? ($d['open'] ?? null) : null;
            $close  = is_array($d) ? ($d['close'] ?? null) : null;
            $closed = ! is_array($d) || ! empty($d['closed']) || ! $open || ! $close;

            $hours[$dow] = [
                'is_open'    => ! $closed,
                'open_time'  => $open ? substr($open, 0, 5) : '00:00',
                'close_time' => $close ? substr($close, 0, 5) : '00:00',
            ];
        }

        return $this->cache = $hours;
    }

    private function raw(): array
    {
        $table  = config('reservations.settings_table', 'settings');
        $name   = config('reservations.settings_name', 'opening_hours');
        $value  = null;

        if (! Schema::hasTable($table)) {
            return [];
        }

        if (Schema::hasColumn($table, $name)) {
            $value = DB::table($table)->value($name);
        } else {
            foreach (['key', 'name', 'setting_key'] as $keyCol) {
                foreach (['value', 'setting_value'] as $valCol) {
                    if (Schema::hasColumn($table, $keyCol) && Schema::hasColumn($table, $valCol)) {
                        $value = DB::table($table)->where($keyCol, $name)->value($valCol);
                        break 2;
                    }
                }
            }
        }

        // The JSON may be stored as a string, or double-encoded.
        for ($i = 0; $i < 2 && is_string($value); $i++) {
            $value = json_decode($value, true);
        }

        return is_array($value) ? $value : [];
    }
}
