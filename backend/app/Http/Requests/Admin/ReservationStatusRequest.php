<?php

namespace App\Http\Requests\Admin;

use App\Enums\ReservationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cambio de estado de una reserva desde el panel.
 * Al cancelar, `refund` indica cuánto se devuelve:
 *   - "policy": lo que diga la política (100 % o 75 %);
 *   - "full": el 100 % (p. ej. si cancela el hotel).
 */
class ReservationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ReservationStatus::class)],
            'refund' => ['required_if:status,cancelled', Rule::in(['policy', 'full'])],
        ];
    }

    public function attributes(): array
    {
        return ['status' => 'el estado', 'refund' => 'el reembolso'];
    }
}
