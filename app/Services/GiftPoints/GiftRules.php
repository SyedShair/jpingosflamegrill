<?php

namespace App\Services\GiftPoints;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The points rules, as set in Admin > Points Rules.
 * If nothing has been saved there yet, the values in config/giftpoints.php are used, so nothing changes
 * until you save the page for the first time.
 */
class GiftRules
{
    private const CACHE_KEY = 'giftpoints.rules';

    /** @return array{per_pound: float, expires_in_days: int, counting_starts_at: ?string, tiers: array<int,float>} */
    public static function all(): array
    {
        return Cache::remember(self::CACHE_KEY, 600, function () {
            $rules = [
                'per_pound'          => (float) config('giftpoints.points_per_pound', 1),
                'expires_in_days'    => (int) config('giftpoints.expires_in_days', 90),
                'counting_starts_at' => config('giftpoints.counting_starts_at') ?: null,
                'tiers'              => self::normaliseTiers((array) config('giftpoints.tiers', [])),
            ];

            try {
                if (! Schema::hasTable('gift_point_rules')) {
                    return $rules;
                }

                $row = DB::table('gift_point_rules')->orderByDesc('id')->first();
                if (! $row) {
                    return $rules;
                }

                $tiers = self::normaliseTiers((array) json_decode((string) $row->tiers, true));

                return [
                    'per_pound'          => max(0.01, (float) $row->points_per_pound),
                    'expires_in_days'    => max(1, (int) $row->expires_in_days),
                    'counting_starts_at' => $row->counting_starts_at ?: null,
                    'tiers'              => $tiers ?: $rules['tiers'],
                ];
            } catch (\Throwable $e) {
                return $rules;
            }
        });
    }

    public static function perPound(): float          { return self::all()['per_pound']; }
    public static function expiresInDays(): int       { return self::all()['expires_in_days']; }
    public static function countingStartsAt(): ?string { return self::all()['counting_starts_at']; }

    /** @return array<int,float>  points => £ value, cheapest first */
    public static function tiers(): array             { return self::all()['tiers']; }

    /** @param array<int,array{points:int|string,value:float|string}> $tiers */
    public static function save(float $perPound, int $expiresInDays, ?string $startsAt, array $tiers): void
    {
        $list = [];
        foreach (self::normaliseTiers($tiers) as $points => $value) {
            $list[] = ['points' => $points, 'value' => $value];
        }

        $data = [
            'points_per_pound'   => $perPound,
            'expires_in_days'    => $expiresInDays,
            'counting_starts_at' => $startsAt ?: null,
            'tiers'              => json_encode($list),
            'updated_at'         => now(),
        ];

        $id = DB::table('gift_point_rules')->orderByDesc('id')->value('id');
        if ($id) {
            DB::table('gift_point_rules')->where('id', $id)->update($data);
        } else {
            DB::table('gift_point_rules')->insert($data + ['created_at' => now()]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Accepts either [points => value] or [['points'=>..,'value'=>..], ...] and returns [points => value],
     * cheapest first, dropping anything that is not a positive number.
     *
     * @return array<int,float>
     */
    public static function normaliseTiers(array $tiers): array
    {
        $out = [];
        foreach ($tiers as $key => $row) {
            if (is_array($row)) {
                $points = $row['points'] ?? null;
                $value  = $row['value'] ?? null;
            } else {
                $points = $key;
                $value  = $row;
            }

            if (! is_numeric($points) || ! is_numeric($value)) {
                continue;
            }

            $points = (int) $points;
            $value  = round((float) $value, 2);

            if ($points > 0 && $value > 0) {
                $out[$points] = $value;
            }
        }

        ksort($out);

        return $out;
    }
}
