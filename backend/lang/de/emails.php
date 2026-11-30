<?php

// Texte der Buchungs-E-Mails (Deutsch).
return [
    'hello' => 'Hallo :name!',
    'code' => 'Buchungscode',
    'check_in' => 'Anreise',
    'check_out' => 'Abreise',
    'stay' => 'Aufenthalt',
    'from_time' => 'ab :time Uhr',
    'until_time' => 'bis :time Uhr',
    'nights' => '{1} :count Nacht|[2,*] :count Nächte',
    'guests' => '{1} :count Gast|[2,*] :count Gäste',
    'room_number' => 'Zimmer :number',
    'total' => 'Gesamt',
    'requests' => 'Besondere Wünsche',
    'view_reservation' => 'Meine Buchung ansehen',
    'footer' => [
        'times' => 'Check-in ab :in Uhr · Check-out bis :out Uhr.',
        'demo' => 'AI Hotels ist ein Demo-Projekt: Es wurde keine echte Zahlung abgebucht.',
    ],
    'confirmed' => [
        'subject' => 'Buchung bestätigt · :code',
        'kicker' => 'Buchung bestätigt',
        'intro' => 'Deine Zahlung ist abgeschlossen und deine Buchung ist bestätigt. Hier sind die Details:',
        'paid_with' => 'Bezahlt mit :card: :amount.',
        'free_until' => 'Kostenlose Stornierung bis :date.',
        'late_rule' => 'Danach werden 25 % berechnet und 75 % erstattet.',
        'closing' => 'Wir freuen uns auf dich am Meer!',
    ],
    'cancelled' => [
        'subject' => 'Buchung storniert · :code',
        'kicker' => 'Buchung storniert',
        'intro_customer' => 'Wir haben deine Buchung wie gewünscht storniert.',
        'intro_hotel' => 'Leider müssen wir dir mitteilen, dass das Hotel deine Buchung stornieren musste.',
        'penalty' => 'Stornogebühr',
        'refund' => 'Erstattung',
        'refund_info' => 'Wir erstatten :amount auf die Karte, mit der du bezahlt hast.',
        'no_refund' => 'Es gibt keinen Betrag zu erstatten.',
        'penalty_info' => 'Die Stornierung erfolgte weniger als 72 Stunden vorher, daher fällt eine Gebühr von 25 % an.',
        'closing' => 'Wir hoffen, dich bald im AI Hotels zu sehen.',
    ],
];
