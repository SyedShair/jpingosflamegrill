<?php

namespace App\Mail;

use App\Models\Reservation;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\URL;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ReservationConfirmed extends Mailable
{
    public function __construct(public Reservation $reservation)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your table at ' . config('reservations.restaurant_name') . ' is booked (' . $this->reservation->reference . ')',
        );
    }

    public function content(): Content
    {
        // Signed link: opens the booking status page directly, no email lookup needed.
        $expires = $this->reservation->reservation_date->copy()->addDays(3)->endOfDay();
        if ($expires->isPast()) {
            $expires = now()->addDays(7);
        }

        return new Content(
            view: 'emails.reservation-confirmed',
            with: ['trackUrl' => URL::temporarySignedRoute('storefront.reservation.track', $expires, ['ref' => $this->reservation->reference])],
        );
    }
}
