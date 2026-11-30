<?php

/*
|--------------------------------------------------------------------------
| Reglas de negocio de AI Hotels
|--------------------------------------------------------------------------
| Todo lo que afecta a reservas, precios y cancelaciones se lee de aquí,
| para no tener "números mágicos" repartidos por el código.
*/

return [

    // Zona horaria del hotel: se usa para calcular el plazo de cancelación.
    'timezone' => 'Europe/Madrid',

    // Horarios de entrada y salida (formato 24 h).
    'check_in_time' => '13:00',
    'check_out_time' => '11:00',

    // Cancelación gratuita hasta X horas antes de la hora de check-in.
    'free_cancellation_hours' => 72,

    // Porcentaje que se cobra si se cancela fuera de plazo (0.25 = 25 %).
    'late_cancellation_penalty' => 0.25,

    // Minutos que una reserva pendiente de pago retiene las habitaciones.
    'pending_hold_minutes' => 15,

    // Idiomas disponibles en la web (el primero es el idioma por defecto).
    'locales' => ['es', 'en', 'de'],

    'currency' => 'EUR',

    // Límite de habitaciones en una misma reserva.
    'max_rooms_per_reservation' => 5,

    // Duración máxima de una estancia (noches).
    'max_nights' => 30,

    // Con cuántos días de antelación como máximo se puede reservar.
    'max_days_ahead' => 365,

    // Intentos de inicio de sesión por minuto (por email + IP) antes de bloquear.
    'login_attempts_per_minute' => 5,

    // Longitud máxima de las peticiones especiales del cliente.
    'special_requests_max' => 1000,

    // Dirección de la web React (para los enlaces de los emails).
    'frontend_url' => rtrim(env('FRONTEND_URL', 'http://localhost:5173'), '/'),
];
