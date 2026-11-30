<?php

namespace App\Enums;

/**
 * Ciclo de vida de una reserva.
 *
 *   pending_payment ──pago OK──▶ confirmed ──llega──▶ checked_in ──se va──▶ completed
 *         │                         │
 *         └─caduca / cancela─▶ cancelled ◀─cancela─┘      confirmed ──no llega──▶ no_show
 */
enum ReservationStatus: string
{
    case PendingPayment = 'pending_payment';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case CheckedIn = 'checked_in';
    case Completed = 'completed';
    case NoShow = 'no_show';

    /**
     * Estados que ocupan habitación (cuentan para la disponibilidad).
     * Una reserva pendiente de pago solo ocupa mientras no ha caducado.
     *
     * @return array<int, string>
     */
    public static function occupyingValues(): array
    {
        return [
            self::PendingPayment->value,
            self::Confirmed->value,
            self::CheckedIn->value,
        ];
    }

    /**
     * Cambios de estado permitidos (los usa el panel de administración).
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PendingPayment => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::CheckedIn, self::Cancelled, self::NoShow],
            self::CheckedIn => [self::Completed],
            self::Cancelled, self::Completed, self::NoShow => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
