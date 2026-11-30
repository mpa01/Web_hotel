<?php

// Mensajes propios de la API de AI Hotels (español).
return [
    'admin_only' => 'Solo los administradores pueden hacer esto.',
    'max_nights' => 'La estancia no puede superar las :max noches.',
    'guests_less_than_rooms' => 'Cada habitación necesita al menos un huésped: indica más huéspedes o menos habitaciones.',
    'guests_exceed_rooms' => 'No caben tantos huéspedes en :rooms habitación(es). Añade más habitaciones.',
    'room_unavailable' => 'La habitación :number ya no está disponible en esas fechas. Elige otra.',
    'room_capacity' => 'En la habitación :number caben como máximo :max huéspedes.',
    'cannot_cancel' => 'Esta reserva ya no se puede cancelar.',
    'reset_link_sent' => 'Si el email está registrado, te hemos enviado un enlace para restablecer la contraseña.',
    'invalid_transition' => 'Una reserva «:from» no puede pasar a «:to».',
    'before_arrival' => 'Todavía no es el día de llegada: el check-in y el «no presentado» se hacen a partir de ese día.',
    'rooms_taken' => 'No se puede confirmar: otras reservas ocupan ya la(s) habitación(es) :numbers en esas fechas.',
    'status' => [
        'pending_payment' => 'pendiente de pago',
        'confirmed' => 'confirmada',
        'cancelled' => 'cancelada',
        'checked_in' => 'en curso',
        'completed' => 'completada',
        'no_show' => 'no presentado',
    ],
];
