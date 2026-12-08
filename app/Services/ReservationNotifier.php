<?php

namespace App\Services;

use App\Mail\ReservationChanged;
use App\Mail\ReservationConfirmed;
use App\Models\Reservation;
use App\Models\ReservationSetting;
use Illuminate\Support\Facades\Mail;

class ReservationNotifier
{
    /** Email the customer their confirmation. Never throws. */
    public function sendEmail(Reservation $r): bool
    {
        try {
            Mail::to($r->email)->send(new ReservationConfirmed($r));
            $r->update(['confirmation_sent_at' => now()]);

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Tell the guest their booking was updated or cancelled ($kind = 'updated' | 'cancelled'). Never throws. */
    public function sendChange(Reservation $r, string $kind): bool
    {
        if (! ReservationSetting::current()->send_confirmation_email) {
            return false;
        }

        try {
            Mail::to($r->email)->send(new ReservationChanged($r, $kind));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
