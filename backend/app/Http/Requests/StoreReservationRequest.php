<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesStayDates;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Nueva reserva: POST /api/reservations
 *
 * {
 *   "check_in": "2027-07-01",
 *   "check_out": "2027-07-05",
 *   "rooms": [ {"room_id": 12, "guests": 2}, {"room_id": 37, "guests": 3} ],
 *   "special_requests": "Llegaremos tarde"
 * }
 *
 * Aquí se valida el formato. Que las habitaciones estén libres y que quepan
 * los huéspedes lo comprueba ReservationService dentro de la transacción.
 */
class StoreReservationRequest extends FormRequest
{
    use ValidatesStayDates;

    public function authorize(): bool
    {
        return true;   // la ruta ya exige estar registrado (auth:sanctum)
    }

    public function rules(): array
    {
        return [
            ...$this->stayRules(),
            'rooms' => ['required', 'array', 'min:1', 'max:'.config('hotel.max_rooms_per_reservation')],
            'rooms.*' => ['required', 'array:room_id,guests'],
            'rooms.*.room_id' => ['required', 'integer', 'distinct', 'exists:rooms,id'],
            'rooms.*.guests' => ['required', 'integer', 'min:1', 'max:20'],
            'special_requests' => ['nullable', 'string', 'max:'.config('hotel.special_requests_max')],
        ];
    }

    public function after(): array
    {
        return [fn (Validator $v) => $this->validateStayLength($v)];
    }
}
