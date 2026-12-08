<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * php artisan guestplan:probe [--date=2026-12-10] [--party=2]
 * Read-only checks (GET only). Nothing is created in GuestPlan. The access key is never printed.
 */
class GuestplanProbe extends Command
{
    protected $signature = 'guestplan:probe {--date= : Date to check (default: tomorrow)} {--party=2 : Party size}';
    protected $description = 'Read-only GuestPlan checks: restaurant, availability and existing reservations';

    public function handle(): int
    {
        $c = config('reservations.guestplan');

        if (! filled($c['base_url'] ?? null) || ! filled($c['access_key'] ?? null) || ! filled($c['restaurant_id'] ?? null)) {
            $this->error('Missing GUESTPLAN_* values in .env (then run php artisan config:clear).');

            return self::FAILURE;
        }

        $base  = rtrim($c['base_url'], '/') . '/restaurants/' . $c['restaurant_id'];
        $date  = $this->option('date') ?: now()->addDay()->toDateString();
        $party = (int) $this->option('party');

        $calls = [
            ['GET', $base . '/availability', ['date' => $date, 'partySize' => $party]],
            ['GET', $base . '/availability', []],
            ['GET', $base . '/reservations', ['date' => $date]],
            ['GET', $base . '/reservations', []],
        ];

        foreach ($calls as [$method, $url, $query]) {
            $this->line('');
            $this->info($method . ' ' . $url . ($query ? '?' . http_build_query($query) : ''));

            try {
                $r = Http::withToken($c['access_key'])->acceptJson()->timeout(15)->get($url, $query);
                $this->line('HTTP ' . $r->status());
                $this->line(mb_substr($r->body(), 0, 4000));
            } catch (\Throwable $e) {
                $this->error($e->getMessage());
            }
        }

        $this->line('');
        $this->warn('If reservations are listed above, remove guest names, emails and phone numbers before sharing the output.');

        return self::SUCCESS;
    }
}
