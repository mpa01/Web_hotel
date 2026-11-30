<?php

namespace App\Listeners;

use App\Models\EmailLog;
use Illuminate\Mail\Events\MessageSent;
use Symfony\Component\Mime\Address;

/**
 * Buzón de pruebas: guarda una copia de cada email enviado en la tabla
 * email_logs, para verlo desde el panel de administración.
 *
 * En local MAIL_MAILER=log, así que los emails no salen a ningún sitio:
 * esta copia es la forma de leerlos. Laravel registra este listener solo
 * (descubrimiento automático de app/Listeners).
 *
 * Si el email pertenece a una reserva, quien lo envía añade la cabecera
 * X-Reservation-Id y la copia queda enlazada con esa reserva.
 */
class StoreEmailCopy
{
    public const RESERVATION_HEADER = 'X-Reservation-Id';

    public function handle(MessageSent $event): void
    {
        $email = $event->message;

        $to = implode(', ', array_map(fn (Address $a) => $a->getAddress(), $email->getTo()));
        $reservationId = $email->getHeaders()->get(self::RESERVATION_HEADER)?->getBodyAsString();

        EmailLog::create([
            'to_email' => $to,
            'subject' => (string) $email->getSubject(),
            'html_body' => (string) ($email->getHtmlBody() ?? nl2br(e((string) $email->getTextBody()))),
            'reservation_id' => is_numeric($reservationId) ? (int) $reservationId : null,
        ]);
    }
}
