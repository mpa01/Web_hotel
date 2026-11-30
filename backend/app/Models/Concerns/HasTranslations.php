<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Ayuda para modelos con una tabla de traducciones (relación "translations").
 *
 * $roomType->translation('de')  → la fila en alemán, o en español si no existe.
 * $roomType->translated('name') → el campo en el idioma actual de la petición.
 */
trait HasTranslations
{
    public function translation(?string $locale = null): ?Model
    {
        $locale ??= app()->getLocale();
        $fallback = config('hotel.locales')[0];

        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations->firstWhere('locale', $fallback);
    }

    public function translated(string $field, ?string $locale = null): ?string
    {
        return $this->translation($locale)?->{$field};
    }
}
