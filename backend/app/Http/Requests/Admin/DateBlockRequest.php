<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Bloquear fechas de una habitación (room_id) o de todo el hotel (room_id vacío).
 * Se bloquean las noches de start_date a end_date, ambas incluidas.
 *
 * Si hay reservas en esas noches, la API responde 409 con la lista y el admin
 * puede repetir la petición con "confirm": true para bloquear igualmente.
 */
class DateBlockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:255'],
            'confirm' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['room_id' => 'la habitación', 'start_date' => 'la primera noche', 'end_date' => 'la última noche', 'reason' => 'el motivo'];
    }
}
