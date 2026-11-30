<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Elige el idioma de la respuesta (textos traducidos y mensajes de validación).
 *
 * Orden de preferencia:
 *   1. Parámetro ?lang=en en la URL.
 *   2. Cabecera Accept-Language que envía el frontend.
 *   3. Idioma guardado en el perfil del usuario.
 *   4. Idioma por defecto del hotel (el primero de config('hotel.locales')).
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locales = config('hotel.locales');

        $locale = $this->supported($request->query('lang'), $locales)
            // Sin cabecera, getPreferredLanguage() devolvería el primer idioma: por eso se comprueba antes.
            ?? ($request->hasHeader('Accept-Language')
                ? $this->supported($this->firstSupportedLanguage($request, $locales), $locales)
                : null)
            ?? $this->supported($request->user()?->locale, $locales)
            ?? $locales[0];

        app()->setLocale($locale);

        $response = $next($request);
        $response->headers->set('Content-Language', $locale);

        return $response;
    }

    /**
     * Primer idioma de Accept-Language (por orden de preferencia) que admite el hotel.
     * «de-DE,de;q=0.9,en;q=0.8» → «de».
     */
    private function firstSupportedLanguage(Request $request, array $locales): ?string
    {
        foreach ($request->getLanguages() as $language) {
            if ($code = $this->supported($language, $locales)) {
                return $code;
            }
        }

        return null;
    }

    /** Devuelve el idioma si es uno de los admitidos (solo las 2 primeras letras). */
    private function supported(mixed $value, array $locales): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $code = strtolower(substr($value, 0, 2));

        return in_array($code, $locales, true) ? $code : null;
    }
}
