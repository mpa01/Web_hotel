<?php

namespace App\Mail;

use App\Models\Reservation;
use App\Support\Money;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Email de cancelación con la penalización y el reembolso.
 * Indica si canceló el cliente o el hotel.
 */
class ReservationCancelled extends ReservationMail
{
    public function __construct(Reservation $reservation, public bool $byHotel = false)
    {
        parent::__construct($reservation);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('emails.cancelled.subject', ['code' => $this->reservation->code]));
    }

    public function content(): Content
    {
        $locale = app()->getLocale();

        return new Content(view: 'emails.reservation-cancelled', with: [
            ...$this->common(),
            'byHotel' => $this->byHotel,
            'penalty' => Money::format($this->reservation->penalty_amount, $locale),
            'refund' => Money::format($this->reservation->refunded_amount, $locale),
            'hasPenalty' => (float) $this->reservation->penalty_amount > 0,
            'hasRefund' => (float) $this->reservation->refunded_amount > 0,
        ]);
    }
}
