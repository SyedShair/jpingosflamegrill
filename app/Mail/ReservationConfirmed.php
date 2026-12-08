<?php

namespace App\Mail;

use App\Models\Reservation;
use Illuminate\Mail\Mailable;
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
        return new Content(view: 'emails.reservation-confirmed');
    }
}
