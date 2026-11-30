<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Crear o editar un servicio: { "code": "wifi", "icon": "wifi", "translations": {"es": {"name": "…"}, "en": {…}, "de": {…}} }
 */
class AmenityRequest extends FormRequest
{
    /** Iconos disponibles en el frontend (src/components/AmenityIcon.jsx). */
    public const ICONS = [
        'armchair', 'baby', 'bath', 'coffee', 'cup-soda', 'lock', 'shirt', 'snowflake',
        'sofa', 'sun', 'tv', 'umbrella', 'waves', 'wifi', 'wine',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('amenity')?->id;

        $rules = [
            'code' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_]+$/', Rule::unique('amenities', 'code')->ignore($id)],
            'icon' => ['required', Rule::in(self::ICONS)],
            'translations' => ['required', 'array'],
        ];
        foreach (config('hotel.locales') as $locale) {
            $rules["translations.$locale.name"] = ['required', 'string', 'max:100'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'code' => 'el código', 'icon' => 'el icono',
            'translations.es.name' => 'el nombre (español)',
            'translations.en.name' => 'el nombre (inglés)',
            'translations.de.name' => 'el nombre (alemán)',
        ];
    }
}
