<?php

namespace App\Http\Requests\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Validation\Validator;

/**
 * Reglas de fechas de una estancia, comunes a la búsqueda de disponibilidad
 * y a la creación de reservas:
 *
 *   - check_in: hoy o después (hora de Madrid) y como mucho dentro de
 *     config('hotel.max_days_ahead') días;
 *   - check_out: posterior a check_in;
 *   - como mucho config('hotel.max_nights') noches.
 *
 * Las fechas van en formato AAAA-MM-DD.
 */
trait ValidatesStayDates
{
    /** «Hoy» en la zona horaria del hotel, no en la del servidor. */
    protected function hotelToday(): CarbonImmutable
    {
        return CarbonImmutable::now(config('hotel.timezone'))->startOfDay();
    }

    /** @return array<string, array<int, mixed>> */
    protected function stayRules(): array
    {
        $today = $this->hotelToday();

        return [
            'check_in' => [
                'required', 'date_format:Y-m-d',
                'after_or_equal:'.$today->toDateString(),
                'before_or_equal:'.$today->addDays(config('hotel.max_days_ahead'))->toDateString(),
            ],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
        ];
    }

    /** Comprobación que necesita las dos fechas ya validadas: el máximo de noches. */
    protected function validateStayLength(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['check_in', 'check_out'])) {
            return;
        }

        $nights = CarbonImmutable::parse($this->input('check_in'))
            ->diffInDays(CarbonImmutable::parse($this->input('check_out')));

        if ($nights > config('hotel.max_nights')) {
            $validator->errors()->add('check_out', __('messages.max_nights', ['max' => config('hotel.max_nights')]));
        }
    }
}
