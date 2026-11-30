<?php

namespace App\Support;

/**
 * Formato de importes según el idioma (sin depender de la extensión intl):
 *   es / de → «1.232,50 €»     en → «€1,232.50»
 */
class Money
{
    public static function format(string|float|null $amount, string $locale): string
    {
        $value = (float) $amount;
        $decimals = fmod($value, 1.0) === 0.0 ? 0 : 2;

        return $locale === 'en'
            ? '€'.number_format($value, $decimals, '.', ',')
            : number_format($value, $decimals, ',', '.').' €';
    }
}
