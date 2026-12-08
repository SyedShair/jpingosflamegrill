<?php

namespace App\Jobs;

use App\Models\Reservation;
use App\Models\ReservationSetting;
use App\Services\GuestplanClient;
use App\Services\ReservationNotifier;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Not queued: used with dispatchAfterResponse(), so it runs after the guest already sees their
 * confirmation and needs no queue worker. A failure here can never undo or block the booking.
 */
class ProcessNewReservation
{
    use Dispatchable;

    public function __construct(public int $reservationId)
    {
    }

    public function handle(GuestplanClient $guestplan, ReservationNotifier $notifier): void
    {
        $reservation = Reservation::find($this->reservationId);
        if (! $reservation) {
            return;
        }

        $settings = ReservationSetting::current();

        // 1. Customer confirmation email (setting: Send confirmation email)
        if ($settings->send_confirmation_email) {
            $notifier->sendEmail($reservation);
        }

        // 2. GuestPlan (setting: Also send reservations to GuestPlan). OFF = website only.
        if ($settings->guestplan_enabled) {
            $guestplan->sync($reservation);
        }
    }
}
