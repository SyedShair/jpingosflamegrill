<?php

namespace App\Mail;

use App\Models\Reservation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\URL;

class ReservationChanged extends Mailable
{
    /** @param string $kind 'updated' | 'cancelled' */
    public function __construct(public Reservation $reservation, public string $kind)
    {
    }

    public function envelope(): Envelope
    {
        $what = $this->kind === 'cancelled' ? 'has been cancelled' : 'has been updated';

        return new Envelope(subject: 'Your booking ' . $this->reservation->reference . ' ' . $what);
    }

    public function content(): Content
    {
        $expires = $this->reservation->reservation_date->copy()->addDays(3)->endOfDay();
        if ($expires->isPast()) {
            $expires = now()->addDays(7);
        }

        return new Content(
            view: 'emails.reservation-changed',
            with: [
                'kind'     => $this->kind,
                'trackUrl' => URL::temporarySignedRoute('storefront.reservation.track', $expires, ['ref' => $this->reservation->reference]),
                'bookUrl'  => route('storefront.booking'),
            ],
        );
    }
}
