<?php

/*
| Mensajes de validación en español.
| Solo se incluyen las reglas que usa la API; si se añade una regla nueva,
| hay que añadir aquí (y en de/validation.php) su mensaje.
*/
return [
    'accepted' => 'Debes aceptar :attribute.',
    'after' => ':Attribute debe ser una fecha posterior a :date.',
    'after_or_equal' => ':Attribute debe ser una fecha igual o posterior a :date.',
    'array' => ':Attribute no tiene un formato válido.',
    'before_or_equal' => ':Attribute debe ser una fecha igual o anterior a :date.',
    'boolean' => ':Attribute debe ser verdadero o falso.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'date' => ':Attribute no es una fecha válida.',
    'date_format' => ':Attribute debe tener el formato :format.',
    'distinct' => ':Attribute está repetido.',
    'email' => ':Attribute debe ser un email válido.',
    'exists' => ':Attribute no existe.',
    'image' => ':Attribute debe ser una imagen.',
    'in' => ':Attribute no es válido.',
    'integer' => ':Attribute debe ser un número entero.',
    'max' => [
        'array' => ':Attribute no puede tener más de :max elementos.',
        'file' => ':Attribute no puede pesar más de :max kilobytes.',
        'numeric' => ':Attribute no puede ser mayor que :max.',
        'string' => ':Attribute no puede tener más de :max caracteres.',
    ],
    'mimes' => ':Attribute debe ser un archivo de tipo: :values.',
    'min' => [
        'array' => ':Attribute debe tener al menos :min elementos.',
        'file' => ':Attribute debe pesar al menos :min kilobytes.',
        'numeric' => ':Attribute debe ser al menos :min.',
        'string' => ':Attribute debe tener al menos :min caracteres.',
    ],
    'numeric' => ':Attribute debe ser un número.',
    'password' => [
        'letters' => ':Attribute debe contener al menos una letra.',
        'mixed' => ':Attribute debe contener al menos una mayúscula y una minúscula.',
        'numbers' => ':Attribute debe contener al menos un número.',
        'symbols' => ':Attribute debe contener al menos un símbolo.',
        'uncompromised' => ':Attribute ha aparecido en una filtración de datos. Elige otra.',
    ],
    'regex' => 'El formato de :attribute no es válido.',
    'required' => ':Attribute es obligatorio.',
    'string' => ':Attribute debe ser un texto.',
    'unique' => ':Attribute ya está en uso.',

    // Mensajes concretos para un campo y una regla.
    'custom' => [
        'email' => ['unique' => 'Ya existe una cuenta con ese email.'],
    ],

    // Nombres de los campos tal como se muestran al usuario.
    'attributes' => [
        'name' => 'el nombre',
        'email' => 'el email',
        'password' => 'la contraseña',
        'phone' => 'el teléfono',
        'locale' => 'el idioma',
        'token' => 'el enlace de recuperación',
        'check_in' => 'la fecha de llegada',
        'check_out' => 'la fecha de salida',
        'guests' => 'el número de huéspedes',
        'rooms' => 'las habitaciones',
        'rooms.*.room_id' => 'la habitación',
        'rooms.*.guests' => 'los huéspedes de la habitación',
        'special_requests' => 'las peticiones especiales',
    ],
];
