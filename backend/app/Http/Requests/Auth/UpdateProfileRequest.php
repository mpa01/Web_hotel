<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cambios que el cliente puede hacer en su perfil: nombre, teléfono e idioma.
 * El email y el rol no se pueden cambiar desde aquí.
 */
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:120'],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:'.RegisterRequest::PHONE_REGEX],
            'locale' => ['sometimes', 'required', Rule::in(config('hotel.locales'))],
        ];
    }
}
