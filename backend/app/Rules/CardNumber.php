<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Número de tarjeta válido: de 13 a 19 dígitos y que pase el algoritmo de Luhn
 * (el dígito de control que llevan todas las tarjetas reales).
 * Se admiten espacios y guiones, que se ignoran.
 */
class CardNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digits = self::digits($value);

        if (! preg_match('/^\d{13,19}$/', $digits) || ! self::passesLuhn($digits)) {
            $fail(__('payment.invalid_number'));
        }
    }

    /** Quita espacios y guiones: «4242 4242-4242 4242» → «4242424242424242». */
    public static function digits(mixed $value): string
    {
        return is_string($value) ? preg_replace('/[\s-]/', '', $value) : '';
    }

    /**
     * Algoritmo de Luhn: empezando por la derecha, se dobla uno de cada dos
     * dígitos (restando 9 si pasa de 9) y la suma total debe ser múltiplo de 10.
     */
    public static function passesLuhn(string $digits): bool
    {
        $sum = 0;
        $double = false;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $d = (int) $digits[$i];
            if ($double) {
                $d *= 2;
                if ($d > 9) {
                    $d -= 9;
                }
            }
            $sum += $d;
            $double = ! $double;
        }

        return $sum % 10 === 0;
    }
}
