<?php

namespace App\Http\Requests\Admin;

use App\Models\Season;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Crear o editar una temporada con el precio por noche de cada tipo:
 * { "name": "Alta verano 2027", "start_date": "2027-06-15", "end_date": "2027-09-15",
 *   "prices": { "1": "148.50", "2": "195.75" } }   ← room_type_id => precio
 *
 * Regla: dos temporadas no se pueden solapar (si no, una noche tendría dos precios).
 * Los tipos sin precio en la temporada usan su precio base.
 */
class SeasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'prices' => ['array'],
            'prices.*' => ['nullable', 'numeric', 'min:1', 'max:99999'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->hasAny(['start_date', 'end_date'])) {
                return;
            }

            // Los tipos de los precios deben existir.
            $ids = array_keys($this->input('prices', []));
            $known = \App\Models\RoomType::whereIn('id', $ids)->count();
            if ($known !== count($ids)) {
                $v->errors()->add('prices', 'Hay precios de tipos de habitación que no existen.');
            }

            $overlap = Season::query()
                ->touching($this->input('start_date'), $this->input('end_date'))
                ->when($this->route('season'), fn ($q, $season) => $q->whereKeyNot($season->id))
                ->orderBy('start_date')
                ->first();

            if ($overlap) {
                $v->errors()->add('start_date', sprintf(
                    'Se solapa con la temporada «%s» (%s – %s).',
                    $overlap->name,
                    $overlap->start_date->format('d/m/Y'),
                    $overlap->end_date->format('d/m/Y'),
                ));
            }
        }];
    }

    public function attributes(): array
    {
        return ['name' => 'el nombre', 'start_date' => 'la fecha de inicio', 'end_date' => 'la fecha de fin', 'prices.*' => 'el precio'];
    }
}
