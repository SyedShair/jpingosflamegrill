<?php

namespace App\Services;

use App\Mail\ReservationConfirmed;
use App\Models\Reservation;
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
}
