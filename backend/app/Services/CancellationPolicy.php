<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Reglas de cancelación (valores en config/hotel.php):
 *
 *   - Plazo gratuito: hasta 72 h antes de las 13:00 (hora de Madrid) del día de llegada.
 *     Dentro del plazo se devuelve el 100 %.
 *   - Fuera de plazo: penalización del 25 % y se devuelve el 75 %.
 *   - Una reserva pendiente de pago no tiene nada cobrado: se cancela sin coste.
 *   - Solo se pueden cancelar reservas pendientes o confirmadas, y nunca después
 *     de la hora de llegada (a partir de ahí, el hotel la marca como «no presentado»).
 */
class CancellationPolicy
{
    /** Momento de llegada: el día de check-in a las 13:00 en la zona horaria del hotel. */
    public function arrivalMoment(Reservation $reservation): CarbonImmutable
    {
        return CarbonImmutable::parse(
            $reservation->check_in->toDateString().' '.config('hotel.check_in_time'),
            config('hotel.timezone'),
        );
    }

    /** Último momento para cancelar gratis (llegada − 72 h). */
    public function freeUntil(Reservation $reservation): CarbonImmutable
    {
        return $this->arrivalMoment($reservation)->subHours(config('hotel.free_cancellation_hours'));
    }

    /** ¿Se puede cancelar ahora? */
    public function canCancel(Reservation $reservation, ?CarbonInterface $at = null): bool
    {
        $at ??= now();

        return in_array($reservation->status, [ReservationStatus::PendingPayment, ReservationStatus::Confirmed], true)
            && $at->lt($this->arrivalMoment($reservation));
    }

    /**
     * Cuánto se cobraría y se devolvería si se cancela en el momento $at.
     *
     * @return array{cancellable: bool, free: bool, free_until: string, paid: string, penalty: string, refund: string}
     */
    public function quote(Reservation $reservation, ?CarbonInterface $at = null): array
    {
        $at ??= now();
        $freeUntil = $this->freeUntil($reservation);

        // Lo pagado: el total si está confirmada; nada si sigue pendiente de pago.
        $paidCents = $reservation->status === ReservationStatus::Confirmed
            ? (int) round(((float) $reservation->total_amount) * 100)
            : 0;

        // «Hasta 72 h antes» incluye el instante exacto del límite.
        $free = $at->lte($freeUntil);
        $penaltyCents = $free ? 0 : (int) round($paidCents * config('hotel.late_cancellation_penalty'));

        return [
            'cancellable' => $this->canCancel($reservation, $at),
            'free' => $free,
            'free_until' => $freeUntil->toIso8601String(),
            'paid' => PricingService::fromCents($paidCents),
            'penalty' => PricingService::fromCents($penaltyCents),
            'refund' => PricingService::fromCents($paidCents - $penaltyCents),
        ];
    }
}
