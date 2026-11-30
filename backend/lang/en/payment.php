<?php

// Simulated payment gateway (English).
return [
    'invalid_number' => 'The card number is not valid.',
    'expired_card' => 'The card has expired.',
    'invalid_cvc' => 'The CVC must have :digits digits.',
    'declined' => 'The bank declined the card. Please try another card.',
    'not_pending' => 'This booking is not awaiting payment.',
    'hold_expired' => 'The time to pay has run out and the rooms have been released. Please make a new booking.',
    'fields' => [
        'holder' => 'cardholder',
        'number' => 'card number',
        'exp_month' => 'expiry month',
        'exp_year' => 'expiry year',
        'cvc' => 'CVC',
    ],
];
