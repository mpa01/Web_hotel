<?php

/*
| English validation messages.
| Laravel already ships the English messages for every rule; this file only
| adds friendly field names (it is merged with the framework's file).
*/
return [
    'unique' => 'That :attribute is already in use.',

    'custom' => [
        'email' => ['unique' => 'An account with that email already exists.'],
    ],

    'attributes' => [
        'name' => 'name',
        'email' => 'email',
        'password' => 'password',
        'phone' => 'phone number',
        'locale' => 'language',
        'token' => 'reset link',
        'check_in' => 'check-in date',
        'check_out' => 'check-out date',
        'guests' => 'number of guests',
        'rooms' => 'rooms',
        'rooms.*.room_id' => 'room',
        'rooms.*.guests' => 'guests in the room',
        'special_requests' => 'special requests',
    ],
];
