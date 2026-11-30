<?php

// Booking email texts (English).
return [
    'hello' => 'Hello, :name!',
    'code' => 'Booking code',
    'check_in' => 'Check-in',
    'check_out' => 'Check-out',
    'stay' => 'Stay',
    'from_time' => 'from :time',
    'until_time' => 'until :time',
    'nights' => '{1} :count night|[2,*] :count nights',
    'guests' => '{1} :count guest|[2,*] :count guests',
    'room_number' => 'room :number',
    'total' => 'Total',
    'requests' => 'Special requests',
    'view_reservation' => 'View my booking',
    'footer' => [
        'times' => 'Check-in from :in · check-out until :out.',
        'demo' => 'AI Hotels is a demo project: no real payment has been taken.',
    ],
    'confirmed' => [
        'subject' => 'Booking confirmed · :code',
        'kicker' => 'Booking confirmed',
        'intro' => 'Your payment is complete and your booking is confirmed. Here are the details:',
        'paid_with' => 'Paid with :card: :amount.',
        'free_until' => 'Free cancellation until :date.',
        'late_rule' => 'After that, 25% is charged and 75% is refunded.',
        'closing' => 'See you by the sea!',
    ],
    'cancelled' => [
        'subject' => 'Booking cancelled · :code',
        'kicker' => 'Booking cancelled',
        'intro_customer' => 'We have cancelled your booking as you asked.',
        'intro_hotel' => 'We are sorry to let you know that the hotel has had to cancel your booking.',
        'penalty' => 'Penalty',
        'refund' => 'Refund',
        'refund_info' => 'We will refund :amount to the card you paid with.',
        'no_refund' => 'There is nothing to refund.',
        'penalty_info' => 'The booking was cancelled less than 72 hours in advance, so a 25% penalty applies.',
        'closing' => 'We hope to see you soon at AI Hotels.',
    ],
];
