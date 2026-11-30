<?php

// Textos de los emails de reserva (español).
return [
    'hello' => '¡Hola, :name!',
    'code' => 'Código de reserva',
    'check_in' => 'Llegada',
    'check_out' => 'Salida',
    'stay' => 'Estancia',
    'from_time' => 'desde las :time',
    'until_time' => 'hasta las :time',
    'nights' => '{1} :count noche|[2,*] :count noches',
    'guests' => '{1} :count huésped|[2,*] :count huéspedes',
    'room_number' => 'hab. :number',
    'total' => 'Total',
    'requests' => 'Peticiones especiales',
    'view_reservation' => 'Ver mi reserva',
    'footer' => [
        'times' => 'Entrada a partir de las :in · salida hasta las :out.',
        'demo' => 'AI Hotels es un proyecto de demostración: no se ha realizado ningún cobro real.',
    ],
    'confirmed' => [
        'subject' => 'Reserva confirmada · :code',
        'kicker' => 'Reserva confirmada',
        'intro' => 'Tu pago se ha completado y tu reserva está confirmada. Estos son los detalles:',
        'paid_with' => 'Pagado con :card: :amount.',
        'free_until' => 'Cancelación gratuita hasta el :date.',
        'late_rule' => 'Después se cobra el 25 % y se devuelve el 75 %.',
        'closing' => '¡Te esperamos junto al mar!',
    ],
    'cancelled' => [
        'subject' => 'Reserva cancelada · :code',
        'kicker' => 'Reserva cancelada',
        'intro_customer' => 'Hemos cancelado tu reserva como nos pediste.',
        'intro_hotel' => 'Lamentamos comunicarte que el hotel ha tenido que cancelar tu reserva.',
        'penalty' => 'Penalización',
        'refund' => 'Reembolso',
        'refund_info' => 'Devolveremos :amount a la tarjeta con la que pagaste.',
        'no_refund' => 'No hay ningún importe que devolver.',
        'penalty_info' => 'La cancelación se hizo con menos de 72 horas de antelación, por lo que se aplica una penalización del 25 %.',
        'closing' => 'Esperamos verte pronto en AI Hotels.',
    ],
];
