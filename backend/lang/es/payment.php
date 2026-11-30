<?php

// Pasarela de pago simulada (español).
return [
    'invalid_number' => 'El número de tarjeta no es válido.',
    'expired_card' => 'La tarjeta está caducada.',
    'invalid_cvc' => 'El CVC debe tener :digits dígitos.',
    'declined' => 'El banco ha rechazado la tarjeta. Prueba con otra tarjeta.',
    'not_pending' => 'Esta reserva no está pendiente de pago.',
    'hold_expired' => 'El tiempo para pagar ha terminado y las habitaciones se han liberado. Haz una nueva reserva.',
    'fields' => [
        'holder' => 'el titular',
        'number' => 'el número de tarjeta',
        'exp_month' => 'el mes de caducidad',
        'exp_year' => 'el año de caducidad',
        'cvc' => 'el CVC',
    ],
];
