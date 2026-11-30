<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesStayDates;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Habitaciones concretas libres de un tipo:
 * GET /api/availability/{slug}/rooms?check_in&check_out
 */
class FreeRoomsRequest extends FormRequest
{
    use ValidatesStayDates;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->stayRules();
    }

    public function after(): array
    {
        return [fn (Validator $v) => $this->validateStayLength($v)];
    }
}
