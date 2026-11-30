<?php

namespace App\Services;

use App\Mail\ReservationCancelled;
use App\Mail\ReservationConfirmed;
use App\Models\Reservation;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Envía los emails de las reservas en el idioma de la reserva.
 *
 * En local (MAIL_MAILER=log) no salen a internet: el listener StoreEmailCopy
 * guarda una copia en el Buzón de pruebas del panel.
 *
 * Si el envío falla, la reserva NO se deshace (el pago ya está hecho):
 * el error se registra en el log y la web sigue funcionando.
 */
class ReservationMailer
{
    public function confirmed(Reservation $reservation): void
    {
        $this->send($reservation, new ReservationConfirmed($reservation));
    }

    public function cancelled(Reservation $reservation, bool $byHotel): void
    {
        $this->send($reservation, new ReservationCancelled($reservation, $byHotel));
    }

    private function send(Reservation $reservation, $mailable): void
    {
        try {
            Mail::to($reservation->user)->locale($reservation->locale)->send($mailable);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
