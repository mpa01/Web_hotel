<?php

/*
| Validierungsmeldungen auf Deutsch.
| Nur die Regeln, die die API verwendet (siehe es/validation.php).
*/
return [
    'accepted' => ':Attribute muss akzeptiert werden.',
    'after' => ':Attribute muss ein Datum nach dem :date sein.',
    'after_or_equal' => ':Attribute muss ein Datum am oder nach dem :date sein.',
    'array' => ':Attribute hat kein gültiges Format.',
    'before_or_equal' => ':Attribute muss ein Datum am oder vor dem :date sein.',
    'boolean' => ':Attribute muss wahr oder falsch sein.',
    'confirmed' => 'Die Bestätigung von :attribute stimmt nicht überein.',
    'date' => ':Attribute ist kein gültiges Datum.',
    'date_format' => ':Attribute muss dem Format :format entsprechen.',
    'distinct' => ':Attribute ist doppelt vorhanden.',
    'email' => ':Attribute muss eine gültige E-Mail-Adresse sein.',
    'exists' => ':Attribute existiert nicht.',
    'image' => ':Attribute muss ein Bild sein.',
    'in' => ':Attribute ist ungültig.',
    'integer' => ':Attribute muss eine ganze Zahl sein.',
    'max' => [
        'array' => ':Attribute darf höchstens :max Elemente haben.',
        'file' => ':Attribute darf höchstens :max Kilobyte groß sein.',
        'numeric' => ':Attribute darf höchstens :max sein.',
        'string' => ':Attribute darf höchstens :max Zeichen lang sein.',
    ],
    'mimes' => ':Attribute muss eine Datei vom Typ :values sein.',
    'min' => [
        'array' => ':Attribute muss mindestens :min Elemente haben.',
        'file' => ':Attribute muss mindestens :min Kilobyte groß sein.',
        'numeric' => ':Attribute muss mindestens :min sein.',
        'string' => ':Attribute muss mindestens :min Zeichen lang sein.',
    ],
    'numeric' => ':Attribute muss eine Zahl sein.',
    'password' => [
        'letters' => ':Attribute muss mindestens einen Buchstaben enthalten.',
        'mixed' => ':Attribute muss mindestens einen Groß- und einen Kleinbuchstaben enthalten.',
        'numbers' => ':Attribute muss mindestens eine Zahl enthalten.',
        'symbols' => ':Attribute muss mindestens ein Sonderzeichen enthalten.',
        'uncompromised' => ':Attribute ist in einem Datenleck aufgetaucht. Bitte wähle ein anderes.',
    ],
    'regex' => 'Das Format von :attribute ist ungültig.',
    'required' => ':Attribute ist ein Pflichtfeld.',
    'string' => ':Attribute muss ein Text sein.',
    'unique' => ':Attribute ist bereits vergeben.',

    'custom' => [
        'email' => ['unique' => 'Es gibt bereits ein Konto mit dieser E-Mail-Adresse.'],
    ],

    'attributes' => [
        'name' => 'Name',
        'email' => 'E-Mail-Adresse',
        'password' => 'Passwort',
        'phone' => 'Telefonnummer',
        'locale' => 'Sprache',
        'token' => 'Wiederherstellungslink',
        'check_in' => 'Anreisedatum',
        'check_out' => 'Abreisedatum',
        'guests' => 'Anzahl der Gäste',
        'rooms' => 'Zimmer',
        'rooms.*.room_id' => 'Zimmer',
        'rooms.*.guests' => 'Gäste im Zimmer',
        'special_requests' => 'Besondere Wünsche',
    ],
];
