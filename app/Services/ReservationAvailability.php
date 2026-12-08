<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\ReservationSetting;
use App\Models\RestaurantTable;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * All availability rules live here:
 *  - a booking takes ONE table for `dining_duration` minutes
 *  - a party is given the smallest free table that fits them
 *  - two bookings clash when their time ranges overlap on the same table
 */
class ReservationAvailability
{
    private ?ReservationSetting $settings = null;
    private ?Collection $hours = null;
    private ?Collection $tables = null;
    private ?int $ignoreReservationId = null;

    /** When a guest changes their own booking, that booking must not block itself. */
    public function ignoreReservation(?int $id): static
    {
        $this->ignoreReservationId = $id;

        return $this;
    }

    public function settings(): ReservationSetting
    {
        return $this->settings ??= ReservationSetting::current();
    }

    /** Opening hours from the settings table, keyed by day_of_week (0 = Sunday). */
    public function hours(): Collection
    {
        return $this->hours ??= collect(app(RestaurantOpeningHours::class)->all())
            ->map(fn (array $h) => (object) $h);
    }

    /** Active tables, smallest first. */
    public function tables(): Collection
    {
        return $this->tables ??= RestaurantTable::where('is_active', true)->orderBy('seats')->orderBy('id')->get();
    }

    public function maxSeats(): int
    {
        return (int) $this->tables()->max('seats');
    }

    /** @return string[] times like "18:30" that can be booked on this date. */
    public function slotsFor(Carbon $date): array
    {
        $s = $this->settings();
        $h = $this->hours()->get($date->dayOfWeek);

        if (! $s->is_accepting || ! $h || ! $h->is_open || $this->tables()->isEmpty()) {
            return [];
        }

        $day      = $date->toDateString();
        $open     = Carbon::parse("$day {$h->open_time}");
        $last     = Carbon::parse("$day {$h->close_time}")->subMinutes($s->last_seating_before_close);
        $earliest = now()->addMinutes($s->min_notice_minutes);
        $step     = max(5, (int) $s->slot_interval);

        $slots = [];
        for ($t = $open->copy(); $t->lte($last); $t->addMinutes($step)) {
            if ($t->lt($earliest)) {
                continue; // in the past (or too soon)
            }
            $slots[] = $t->format('H:i');
        }

        return $slots;
    }

    /** Upcoming dates (today onwards, never past dates) that have at least one slot. @return Carbon[] */
    public function bookableDates(): array
    {
        $today = Carbon::today();
        $dates = [];
        for ($i = 0; $i <= $this->settings()->advance_days; $i++) {
            $d = $today->copy()->addDays($i);
            if ($this->slotsFor($d)) {
                $dates[] = $d;
            }
        }

        return $dates;
    }

    /** Active reservations between two dates, grouped by Y-m-d. */
    public function occupancy(Carbon $from, Carbon $to): Collection
    {
        return Reservation::active()
            ->when($this->ignoreReservationId, fn ($q, $id) => $q->where('id', '!=', $id))
            ->whereBetween('reservation_date', [$from->toDateString(), $to->toDateString()])
            ->get(['id', 'restaurant_table_id', 'reservation_date', 'start_time', 'end_time'])
            ->groupBy(fn ($r) => $r->reservation_date->toDateString());
    }

    public function endFor(string $date, string $time): string
    {
        return Carbon::parse("$date $time")->addMinutes($this->settings()->dining_duration)->format('H:i:s');
    }

    /** Tables not used by any overlapping reservation. */
    private function freeTables(Collection $tables, Collection $dayReservations, string $start, string $end): Collection
    {
        $busy = $dayReservations
            ->filter(fn ($r) => $r->start_time < $end && $r->end_time > $start)
            ->pluck('restaurant_table_id')
            ->all();

        return $tables->reject(fn ($t) => in_array($t->id, $busy, true));
    }

    /** Every slot for the date, marked available / booked for this party size. */
    public function slotAvailability(Carbon $date, int $party, ?Collection $dayReservations = null): array
    {
        $day    = $date->toDateString();
        $res    = $dayReservations ?? $this->occupancy($date, $date)->get($day, collect());
        $tables = $this->tables()->where('seats', '>=', $party);

        return array_map(function (string $time) use ($day, $res, $tables) {
            $free = $this->freeTables($tables, $res, $time . ':00', $this->endFor($day, $time));

            return [
                'time'      => $time,
                'label'     => Carbon::createFromFormat('H:i', $time)->format('g:i a'),
                'available' => $free->isNotEmpty(),
            ];
        }, $this->slotsFor($date));
    }

    /** Date chips for step 2; a date is disabled when every slot is booked for this party. */
    public function dateOptions(int $party): array
    {
        $dates = $this->bookableDates();
        if (! $dates) {
            return [];
        }

        $occ   = $this->occupancy($dates[0], end($dates));
        $today = Carbon::today();

        return array_map(function (Carbon $d) use ($party, $occ, $today) {
            $slots = $this->slotAvailability($d, $party, $occ->get($d->toDateString(), collect()));

            return [
                'value'     => $d->toDateString(),
                'label'     => $d->isSameDay($today) ? 'Today' : $d->format('D'),
                'num'       => $d->format('j'),
                'month'     => $d->format('M'),
                'available' => collect($slots)->contains('available', true),
            ];
        }, $dates);
    }

    /**
     * Step 1: [partySize => bool available]. A size is disabled only when no table big enough
     * is free at ANY upcoming time. With no reservations everything is enabled.
     */
    public function partySizeAvailability(): array
    {
        $max = $this->maxSeats();
        if ($max === 0) {
            return [];
        }

        $dates    = $this->bookableDates();
        $bestFree = 0;

        if ($dates) {
            $occ = $this->occupancy($dates[0], end($dates));
            foreach ($dates as $d) {
                $day = $d->toDateString();
                $res = $occ->get($day, collect());
                foreach ($this->slotsFor($d) as $time) {
                    $free     = $this->freeTables($this->tables(), $res, $time . ':00', $this->endFor($day, $time));
                    $bestFree = max($bestFree, (int) $free->max('seats'));
                    if ($bestFree >= $max) {
                        break 2;
                    }
                }
            }
        }

        $sizes = [];
        for ($n = 1; $n <= $max; $n++) {
            $sizes[$n] = $n <= $bestFree;
        }

        return $sizes;
    }

    public function isBookable(Carbon $date, string $time): bool
    {
        return in_array($time, $this->slotsFor($date), true);
    }

    /**
     * Pick the smallest free table that fits. MUST run inside a DB transaction:
     * lockForUpdate() makes two guests booking at the same moment queue up instead of double-booking.
     */
    public function claimTable(Carbon $date, string $time, int $party): ?RestaurantTable
    {
        $day   = $date->toDateString();
        $start = $time . ':00';
        $end   = $this->endFor($day, $time);

        $tables = RestaurantTable::where('is_active', true)
            ->where('seats', '>=', $party)
            ->orderBy('seats')->orderBy('id')
            ->lockForUpdate()
            ->get();

        $busy = Reservation::active()
            ->when($this->ignoreReservationId, fn ($q, $id) => $q->where('id', '!=', $id))
            ->whereDate('reservation_date', $day)
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->pluck('restaurant_table_id')
            ->all();

        return $tables->first(fn ($t) => ! in_array($t->id, $busy, true));
    }
}
