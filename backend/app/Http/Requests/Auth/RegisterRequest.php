<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validación del registro de un cliente nuevo.
 * El frontend (zod) aplica las mismas reglas antes de enviar el formulario.
 */
class RegisterRequest extends FormRequest
{
    /** Teléfono: dígitos, espacios, +, guiones y paréntesis (6 a 30 caracteres). */
    public const PHONE_REGEX = '/^[0-9+\s()\-]{6,30}$/';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // El email se guarda siempre en minúsculas para que no haya duplicados por mayúsculas.
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::defaults()],
            'phone' => ['nullable', 'string', 'regex:'.self::PHONE_REGEX],
            'locale' => ['nullable', Rule::in(config('hotel.locales'))],
        ];
    }
}
