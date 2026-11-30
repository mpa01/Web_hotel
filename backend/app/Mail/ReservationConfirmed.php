<?php

namespace App\Mail;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Email de confirmación de reserva (se envía al pagar).
 */
class ReservationConfirmed extends ReservationMail
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: __('emails.confirmed.subject', ['code' => $this->reservation->code]));
    }

    public function content(): Content
    {
        $charge = $this->reservation->payments
            ->where('type', PaymentType::Charge)
            ->where('status', PaymentStatus::Succeeded)
            ->last();

        return new Content(view: 'emails.reservation-confirmed', with: [
            ...$this->common(),
            'card' => $charge ? "{$charge->card_brand} ···· {$charge->card_last4}" : null,
        ]);
    }
}
