<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Support\Str;

/**
 * Pasarela de pago SIMULADA: no se cobra nada de verdad.
 *
 *   - 4000 0000 0000 0002 → rechazada (como haría un banco: «tarjeta denegada»).
 *   - Cualquier otro número válido (Luhn) → aprobada. La de prueba habitual es 4242 4242 4242 4242.
 *
 * De cada operación se guarda un movimiento en `payments` con la marca y los
 * 4 últimos dígitos. NUNCA el número completo ni el CVC.
 * Si algún día se conecta una pasarela real (Stripe, Redsys…), bastaría con
 * otra clase con estos mismos métodos.
 */
class FakePaymentGateway
{
    /** Tarjeta de prueba que el «banco» siempre rechaza. */
    public const DECLINED_CARD = '4000000000000002';

    /**
     * Cobra el importe total de la reserva.
     *
     * @param  string  $number  número de tarjeta solo con dígitos (ya validado con Luhn)
     */
    public function charge(Reservation $reservation, string $number): Payment
    {
        $declined = $number === self::DECLINED_CARD;

        return $reservation->payments()->create([
            'type' => PaymentType::Charge,
            'status' => $declined ? PaymentStatus::Failed : PaymentStatus::Succeeded,
            'amount' => $reservation->total_amount,
            'card_brand' => self::brandOf($number),
            'card_last4' => substr($number, -4),
            'reference' => self::reference(),
            'failure_reason' => $declined ? 'card_declined' : null,
        ]);
    }

    /**
     * Devuelve dinero a la misma tarjeta del último cobro correcto.
     */
    public function refund(Reservation $reservation, string $amount): Payment
    {
        $charge = $reservation->payments()
            ->where('type', PaymentType::Charge->value)
            ->where('status', PaymentStatus::Succeeded->value)
            ->latest('id')
            ->first();

        return $reservation->payments()->create([
            'type' => PaymentType::Refund,
            'status' => PaymentStatus::Succeeded,
            'amount' => $amount,
            'card_brand' => $charge?->card_brand,
            'card_last4' => $charge?->card_last4,
            'reference' => self::reference(),
        ]);
    }

    /** Marca de la tarjeta por sus primeros dígitos. */
    public static function brandOf(string $number): string
    {
        return match (true) {
            str_starts_with($number, '4') => 'Visa',
            (bool) preg_match('/^(5[1-5]|222[1-9]|22[3-9]\d|2[3-6]\d{2}|27[01]\d|2720)/', $number) => 'Mastercard',
            (bool) preg_match('/^3[47]/', $number) => 'American Express',
            default => 'Tarjeta',
        };
    }

    /** Identificador de la operación simulada (como el que daría un banco). */
    private static function reference(): string
    {
        return 'SIM-'.Str::upper(Str::random(16));
    }
}
