<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Registro de servicios en el contenedor.
     */
    public function register(): void
    {
        //
    }

    /**
     * Configuración que se aplica al arrancar la aplicación.
     */
    public function boot(): void
    {
        // Las respuestas JSON van sin la envoltura {"data": …} en recursos sueltos.
        JsonResource::withoutWrapping();

        // Regla de contraseña común a registro y recuperación:
        // 8 caracteres como mínimo, con letras y números.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Límite de intentos de inicio de sesión: frena ataques de fuerza bruta.
        RateLimiter::for('login', function (Request $request) {
            $key = Str::lower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute(config('hotel.login_attempts_per_minute'))->by($key);
        });

        // Intentos de pago por usuario y minuto (frena a quien prueba números de tarjeta a ciegas).
        RateLimiter::for('payments', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));

        // Límite para las peticiones de recuperación de contraseña (evita spam de emails).
        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));

        // El enlace del email de recuperación lleva a la web React, no al backend.
        ResetPassword::createUrlUsing(fn (User $user, string $token) => config('hotel.frontend_url')
            .'/reset-password?'.http_build_query(['token' => $token, 'email' => $user->email]));
    }
}
