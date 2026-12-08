<?php

namespace App\Livewire\Booking;

use App\Jobs\ProcessNewReservation;
use App\Models\Reservation;
use App\Services\ReservationAvailability;
use App\Services\RestaurantOpeningHours;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Component;

class BookTable extends Component
{
    public int $step = 1;               // 1 party size, 2 date & time, 3 details, 4 confirmation
    public ?int $partySize = null;
    public ?string $date = null;        // Y-m-d
    public ?string $time = null;        // H:i

    public $name = '';
    public $email = '';
    public $phone = '';
    public $notes = '';

    public ?string $reference = null;

    protected function svc(): ReservationAvailability
    {
        return app(ReservationAvailability::class);
    }

    #[Computed]
    public function partySizes(): array
    {
        return $this->svc()->partySizeAvailability();
    }

    #[Computed]
    public function maxSeats(): int
    {
        return $this->svc()->maxSeats();
    }

    /** For the sidebar: the restaurant's hours from the settings table, today highlighted. */
    #[Computed]
    public function openingHours(): array
    {
        $hours = app(RestaurantOpeningHours::class)->all();
        $names = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday'];
        $fmt   = fn (string $t) => Carbon::createFromFormat('H:i', $t)->format('g:i a');

        $rows = [];
        foreach ($names as $dow => $label) {
            $h      = $hours[$dow];
            $rows[] = [
                'label'  => $label,
                'today'  => $dow === now()->dayOfWeek,
                'closed' => ! $h['is_open'],
                'text'   => $h['is_open'] ? $fmt($h['open_time']) . ' – ' . $fmt($h['close_time']) : 'Closed',
            ];
        }

        return $rows;
    }

    #[Computed]
    public function maxStep(): int
    {
        return $this->time ? 3 : ($this->partySize ? 2 : 1);
    }

    // ---- Step 1 -> 2 ----
    public function selectPartySize(int $size): void
    {
        if (empty($this->partySizes[$size])) {
            return; // disabled / fully booked
        }

        $this->partySize = $size;
        $this->time      = null;
        $this->date      = $this->firstAvailableDate();
        $this->step      = 2;
        $this->resetErrorBag();
    }

    public function selectDate(string $value): void
    {
        $option = collect($this->svc()->dateOptions((int) $this->partySize))->firstWhere('value', $value);
        if (! $option || ! $option['available']) {
            return;
        }

        $this->date = $value;
        $this->time = null;
        $this->resetErrorBag();
    }

    // ---- Step 2 -> 3 ----
    public function selectTime(string $time): void
    {
        if (! $this->date || ! $this->partySize) {
            return;
        }

        $slots = $this->svc()->slotAvailability(Carbon::parse($this->date), $this->partySize);
        $slot  = collect($slots)->firstWhere('time', $time);
        if (! $slot || ! $slot['available']) {
            return;
        }

        $this->time = $time;
        $this->resetErrorBag();
        $this->step = 3;
    }

    public function goToStep(int $step): void
    {
        if ($step >= 1 && $step <= $this->maxStep) {
            $this->step = $step;

            // Going (back) to step 2 with no date chosen: pre-select the first date with free times.
            if ($step === 2 && ! $this->date) {
                $this->date = $this->firstAvailableDate();
            }
        }
    }

    /** First upcoming date that still has at least one free time for this party size. */
    protected function firstAvailableDate(): ?string
    {
        $first = collect($this->svc()->dateOptions((int) $this->partySize))->firstWhere('available', true);

        return $first['value'] ?? null;
    }

    // ---- Step 3 -> 4 ----
    public function submit(): void
    {
        if (! $this->partySize || ! $this->date || ! $this->time) {
            $this->step = 1;

            return;
        }

        // Spam guard. If the cache store is unavailable it must never block a real booking.
        $key = 'table-booking:' . request()->ip();
        try {
            if (RateLimiter::tooManyAttempts($key, 8)) {
                $this->addError('form', 'Too many attempts. Please try again in a few minutes.');

                return;
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $data = $this->validate([
            'name'  => 'required|string|min:2|max:100',
            'email' => 'required|email:rfc|max:150',
            'phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'notes' => 'nullable|string|max:500',
        ], [
            'phone.regex' => 'Please enter a valid phone number.',
        ]);

        try {
            RateLimiter::hit($key, 600);
        } catch (\Throwable $e) {
            report($e);
        }

        $svc         = $this->svc();
        $date        = Carbon::parse($this->date);
        $reservation = null;

        try {
            $bookable = $svc->isBookable($date, $this->time);

            if ($bookable) {
            $reservation = DB::transaction(function () use ($svc, $date, $data) {
                $table = $svc->claimTable($date, $this->time, $this->partySize);
                if (! $table) {
                    return null;
                }

                return Reservation::create([
                    'restaurant_table_id' => $table->id,
                    'reservation_date'    => $date->toDateString(),
                    'start_time'          => $this->time . ':00',
                    'end_time'            => $svc->endFor($date->toDateString(), $this->time),
                    'party_size'          => $this->partySize,
                    'name'                => $data['name'],
                    'email'               => $data['email'],
                    'phone'               => $data['phone'],
                    'notes'               => ($data['notes'] ?? null) ?: null,
                    'status'              => 'confirmed',
                ]);
            });
            }
        } catch (\Throwable $e) {
            // Real failure (e.g. table missing, database error): log it and tell the guest, never fail silently.
            report($e);
            $this->addError('form', 'Sorry, we could not save your booking. Please try again, or call us on ' . config('reservations.phone') . '.');

            return;
        }

        if (! $reservation) {
            // Someone took the last table a moment ago: send the guest back to pick another time.
            $this->time = null;
            $this->step = 2;
            $this->addError('time', 'Sorry, that time has just been taken. Please choose another.');

            return;
        }

        // Email + GuestPlan run after the response, so the guest never waits on them and they can't undo the booking.
        ProcessNewReservation::dispatchAfterResponse($reservation->id);

        $this->reference = $reservation->reference;
        $this->step      = 4;
    }

    public function startOver(): void
    {
        $this->reset();
    }

    public function render()
    {
        $dateChips = [];
        $timeSlots = [];

        if ($this->step === 2 && $this->partySize) {
            $svc       = $this->svc();
            $dateChips = $svc->dateOptions($this->partySize);
            $timeSlots = $this->date
                ? $svc->slotAvailability(Carbon::parse($this->date), $this->partySize)
                : [];
        }

        return view('livewire.booking.book-table', [
            'dateChips' => $dateChips,
            'timeSlots' => $timeSlots,
        ]);
    }
}
