<?php

namespace App\Livewire\Booking;

use App\Models\Reservation;
use App\Services\ReservationAvailability;
use App\Services\ReservationNotifier;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Customer-side "track, change or cancel my reservation".
 * Two ways in: (1) reference + email, (2) a signed link from the confirmation email / page.
 * A booking is never shown from the reference alone: the email must match.
 */
class TrackReservation extends Component
{
    public $reference = '';
    public $email = '';

    /** Locked: the browser can't swap this for someone else's booking id. */
    #[Locked]
    public ?int $reservationId = null;

    public $mode = 'view';          // view | edit
    public $notice = null;

    // "Change booking" form
    public $editPartySize = null;
    public $editDate = null;        // Y-m-d
    public $editTime = null;        // H:i
    public $editName = '';
    public $editPhone = '';
    public $editNotes = '';

    public function mount(): void
    {
        $ref = strtoupper(trim((string) request()->query('ref', '')));
        $this->reference = $ref;

        // Valid signed link (from our email or confirmation page) opens the booking directly.
        if ($ref !== '' && request()->hasValidSignature()) {
            $this->reservationId = Reservation::where('reference', $ref)->value('id');
        }
    }

    protected function current(): ?Reservation
    {
        return $this->reservationId ? Reservation::find($this->reservationId) : null;
    }

    /** Availability engine that ignores the guest's own booking, so it never blocks itself. */
    protected function svc(Reservation $r): ReservationAvailability
    {
        return (new ReservationAvailability())->ignoreReservation($r->id);
    }

    // ------------------------------------------------------------ lookup
    public function lookup(): void
    {
        $data = $this->validate([
            'reference' => 'required|string|max:20',
            'email'     => 'required|email|max:150',
        ], [
            'reference.required' => 'Please enter your booking reference.',
            'email.required'     => 'Please enter the email you booked with.',
        ]);

        $key = 'track-reservation:' . request()->ip();
        try {
            if (RateLimiter::tooManyAttempts($key, 10)) {
                $this->addError('reference', 'Too many attempts. Please wait a minute and try again.');

                return;
            }
            RateLimiter::hit($key, 60);
        } catch (\Throwable $e) {
            report($e); // a cache problem must never block a customer
        }

        $reservation = Reservation::where('reference', strtoupper(trim($data['reference'])))
            ->whereRaw('LOWER(email) = ?', [strtolower(trim($data['email']))])
            ->first();

        if (! $reservation) {
            $this->reservationId = null;
            $this->addError('reference', "We couldn't find a booking with that reference and email. Please check and try again.");

            return;
        }

        $this->reservationId = $reservation->id;
    }

    public function searchAgain(): void
    {
        $this->reservationId = null;
        $this->email         = '';
        $this->mode          = 'view';
        $this->notice        = null;
        $this->resetErrorBag();
    }

    // ------------------------------------------------------------ cancel
    public function cancelBooking(): void
    {
        $this->resetErrorBag();
        $r = $this->current();

        if (! $r || ! $r->customerCanModify()) {
            $this->addError('action', 'This booking can no longer be cancelled online. Please call us on ' . config('reservations.phone') . '.');

            return;
        }

        $r->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => 'customer']);

        defer(fn () => app(ReservationNotifier::class)->sendChange($r->fresh(), 'cancelled'));

        $this->mode   = 'view';
        $this->notice = 'Your booking has been cancelled.';
    }

    // ------------------------------------------------------------ change
    public function startEdit(): void
    {
        $this->resetErrorBag();
        $r = $this->current();

        if (! $r || ! $r->customerCanModify()) {
            $this->addError('action', 'This booking can no longer be changed online. Please call us on ' . config('reservations.phone') . '.');

            return;
        }

        $this->editPartySize = $r->party_size;
        $this->editDate      = $r->reservation_date->toDateString();
        $this->editTime      = substr($r->start_time, 0, 5);
        $this->editName      = $r->name;
        $this->editPhone     = $r->phone;
        $this->editNotes     = (string) $r->notes;
        $this->mode          = 'edit';
        $this->notice        = null;
    }

    public function cancelEdit(): void
    {
        $this->mode = 'view';
        $this->resetErrorBag();
    }

    /** Party size changed: keep date/time if still free for the new size, otherwise move to the first free date. */
    public function updatedEditPartySize(): void
    {
        $r = $this->current();
        if (! $r) {
            return;
        }

        $svc   = $this->svc($r);
        $party = max(1, min($svc->maxSeats(), (int) $this->editPartySize));
        $this->editPartySize = $party;

        $chips = collect($svc->dateOptions($party));
        $cur   = $chips->firstWhere('value', $this->editDate);

        if (! $cur || ! $cur['available']) {
            $this->editDate = $chips->firstWhere('available', true)['value'] ?? null;
            $this->editTime = null;

            return;
        }

        $slot = collect($svc->slotAvailability(Carbon::parse($this->editDate), $party))->firstWhere('time', $this->editTime);
        if (! $slot || ! $slot['available']) {
            $this->editTime = null;
        }
    }

    public function selectEditDate(string $value): void
    {
        $r = $this->current();
        if (! $r) {
            return;
        }

        $chip = collect($this->svc($r)->dateOptions((int) $this->editPartySize))->firstWhere('value', $value);
        if (! $chip || ! $chip['available']) {
            return;
        }

        $this->editDate = $value;
        $this->editTime = null;
        $this->resetErrorBag('editTime');
    }

    public function selectEditTime(string $time): void
    {
        $r = $this->current();
        if (! $r || ! $this->editDate) {
            return;
        }

        $slots = $this->svc($r)->slotAvailability(Carbon::parse($this->editDate), (int) $this->editPartySize);
        $slot  = collect($slots)->firstWhere('time', $time);
        if (! $slot || ! $slot['available']) {
            return;
        }

        $this->editTime = $time;
        $this->resetErrorBag('editTime');
    }

    public function saveEdit(): void
    {
        $r = $this->current();

        if (! $r || ! $r->customerCanModify()) {
            $this->mode = 'view';
            $this->addError('action', 'This booking can no longer be changed online. Please call us on ' . config('reservations.phone') . '.');

            return;
        }

        $data = $this->validate([
            'editName'      => 'required|string|min:2|max:100',
            'editPhone'     => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'editNotes'     => 'nullable|string|max:500',
            'editPartySize' => 'required|integer|min:1|max:50',
            'editDate'      => 'required|date_format:Y-m-d',
            'editTime'      => 'required|date_format:H:i',
        ], [
            'editPhone.regex'    => 'Please enter a valid phone number.',
            'editTime.required'  => 'Please choose a time.',
            'editDate.required'  => 'Please choose a date.',
        ]);

        $svc   = $this->svc($r);
        $date  = Carbon::parse($data['editDate']);
        $party = (int) $data['editPartySize'];

        if (! $svc->isBookable($date, $data['editTime'])) {
            $this->editTime = null;
            $this->addError('editTime', 'That time is no longer available. Please choose another.');

            return;
        }

        try {
            $result = DB::transaction(function () use ($r, $svc, $date, $data, $party) {
                $row = Reservation::lockForUpdate()->find($r->id);
                if (! $row || ! in_array($row->status, ['pending', 'confirmed'], true)) {
                    return false;
                }

                $table = $svc->claimTable($date, $data['editTime'], $party);
                if (! $table) {
                    return null;
                }

                $row->update([
                    'restaurant_table_id' => $table->id,
                    'reservation_date'    => $date->toDateString(),
                    'start_time'          => $data['editTime'] . ':00',
                    'end_time'            => $svc->endFor($date->toDateString(), $data['editTime']),
                    'party_size'          => $party,
                    'name'                => $data['editName'],
                    'phone'               => $data['editPhone'],
                    'notes'               => ($data['editNotes'] ?? null) ?: null,
                    'customer_updated_at' => now(),
                ]);

                return true;
            });
        } catch (\Throwable $e) {
            report($e);
            $this->addError('action', 'Sorry, we could not save your changes. Please try again, or call us on ' . config('reservations.phone') . '.');

            return;
        }

        if ($result === false) {
            $this->mode = 'view';
            $this->addError('action', 'This booking can no longer be changed.');

            return;
        }

        if ($result === null) {
            $this->editTime = null;
            $this->addError('editTime', 'Sorry, that time has just been taken. Please choose another.');

            return;
        }

        defer(fn () => app(ReservationNotifier::class)->sendChange(Reservation::find($r->id), 'updated'));

        $this->mode   = 'view';
        $this->notice = 'Your booking has been updated.';
        $this->resetErrorBag();
    }

    public function render()
    {
        $reservation = $this->current();
        $dateChips   = [];
        $timeSlots   = [];
        $maxSeats    = 0;

        if ($reservation && $this->mode === 'edit') {
            $svc       = $this->svc($reservation);
            $party     = max(1, (int) $this->editPartySize);
            $maxSeats  = $svc->maxSeats();
            $dateChips = $svc->dateOptions($party);
            $timeSlots = $this->editDate ? $svc->slotAvailability(Carbon::parse($this->editDate), $party) : [];
        }

        return view('livewire.booking.track-reservation', [
            'reservation' => $reservation,
            'canModify'   => $reservation ? $reservation->customerCanModify() : false,
            'dateChips'   => $dateChips,
            'timeSlots'   => $timeSlots,
            'maxSeats'    => $maxSeats,
        ]);
    }
}
