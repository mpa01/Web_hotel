<?php

namespace App\Mail;

use App\Listeners\StoreEmailCopy;
use App\Models\Reservation;
use App\Services\CancellationPolicy;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * Base de los emails de reserva: datos comunes para las plantillas y la
 * cabecera X-Reservation-Id, con la que el Buzón de pruebas enlaza cada email
 * con su reserva.
 */
abstract class ReservationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Reservation $reservation)
    {
        $this->reservation->loadMissing('user', 'rooms.room', 'rooms.roomType.translations', 'payments');
    }

    public function headers(): Headers
    {
        return new Headers(text: [StoreEmailCopy::RESERVATION_HEADER => (string) $this->reservation->id]);
    }

    /**
     * Datos ya formateados en el idioma del email (lo fija Mail::locale()).
     *
     * @return array<string, mixed>
     */
    protected function common(): array
    {
        $r = $this->reservation;
        $locale = app()->getLocale();
        // Formatos largos de cada idioma: «miércoles, 10 de febrero de 2027»,
        // «Wednesday, February 10, 2027», «Mittwoch, 10. Februar 2027».
        $date = fn ($d) => $d->locale($locale)->isoFormat('dddd, LL');

        return [
            'reservation' => $r,
            'customerName' => $r->user->name,
            'checkIn' => $date($r->check_in),
            'checkOut' => $date($r->check_out),
            'checkInTime' => config('hotel.check_in_time'),
            'checkOutTime' => config('hotel.check_out_time'),
            'rooms' => $r->rooms->map(fn ($line) => [
                'type' => $line->roomType->translated('name', $locale),
                'number' => $line->room->number,
                'guests' => $line->guests,
                'price' => Money::format($line->price_total, $locale),
            ]),
            'total' => Money::format($r->total_amount, $locale),
            'freeUntil' => app(CancellationPolicy::class)->freeUntil($r)->locale($locale)->isoFormat('LLL'),
            'reservationUrl' => config('hotel.frontend_url').'/mis-reservas/'.$r->code,
        ];
    }
}
