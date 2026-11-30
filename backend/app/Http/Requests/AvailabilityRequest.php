<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesStayDates;
use App\Models\RoomType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Búsqueda de disponibilidad: GET /api/availability?check_in&check_out&guests&rooms
 *
 * - guests: total de huéspedes.
 * - rooms: cuántas habitaciones quiere (1 por defecto). Cada habitación lleva
 *   al menos 1 huésped, así que guests >= rooms; y no puede haber más huéspedes
 *   de los que caben en esas habitaciones.
 */
class AvailabilityRequest extends FormRequest
{
    use ValidatesStayDates;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            ...$this->stayRules(),
            'guests' => ['required', 'integer', 'min:1', 'max:'.$this->maxGuests()],
            'rooms' => ['sometimes', 'integer', 'min:1', 'max:'.config('hotel.max_rooms_per_reservation')],
        ];
    }

    public function after(): array
    {
        return [
            fn (Validator $v) => $this->validateStayLength($v),
            function (Validator $v) {
                if ($v->errors()->hasAny(['guests', 'rooms'])) {
                    return;
                }
                $rooms = $this->roomsCount();
                $guests = (int) $this->input('guests');

                if ($guests < $rooms) {
                    $v->errors()->add('guests', __('messages.guests_less_than_rooms'));
                } elseif ($guests > $rooms * $this->largestCapacity()) {
                    $v->errors()->add('guests', __('messages.guests_exceed_rooms', ['rooms' => $rooms]));
                }
            },
        ];
    }

    public function roomsCount(): int
    {
        return (int) $this->input('rooms', 1);
    }

    /** Capacidad del tipo de habitación más grande que está a la venta. */
    private function largestCapacity(): int
    {
        return (int) RoomType::query()->active()->max('capacity') ?: 1;
    }

    /** Máximo absoluto de huéspedes: todas las habitaciones permitidas, llenas. */
    private function maxGuests(): int
    {
        return config('hotel.max_rooms_per_reservation') * $this->largestCapacity();
    }
}
