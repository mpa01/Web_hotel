<?php

// AI Hotels API messages (English).
return [
    'admin_only' => 'Only administrators can do this.',
    'max_nights' => 'A stay cannot be longer than :max nights.',
    'guests_less_than_rooms' => 'Each room needs at least one guest: add guests or choose fewer rooms.',
    'guests_exceed_rooms' => 'That many guests do not fit in :rooms room(s). Please add more rooms.',
    'room_unavailable' => 'Room :number is no longer available for those dates. Please choose another one.',
    'room_capacity' => 'Room :number sleeps :max guests at most.',
    'cannot_cancel' => 'This booking can no longer be cancelled.',
    'reset_link_sent' => 'If that email is registered, we have sent you a link to reset your password.',
    'invalid_transition' => 'A booking that is ":from" cannot change to ":to".',
    'before_arrival' => 'It is not the arrival day yet: check-in and no-show can only be set from that day.',
    'rooms_taken' => 'It cannot be confirmed: other bookings already occupy room(s) :numbers on those dates.',
    'status' => [
        'pending_payment' => 'awaiting payment',
        'confirmed' => 'confirmed',
        'cancelled' => 'cancelled',
        'checked_in' => 'in progress',
        'completed' => 'completed',
        'no_show' => 'no-show',
    ],
];
