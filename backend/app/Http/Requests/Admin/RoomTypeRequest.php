<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Crear o editar un tipo de habitación, con sus textos en los 3 idiomas.
 *
 * {
 *   "slug": "suite-atardecer", "capacity": 2, "size_m2": 45, "base_price": "260.00",
 *   "is_active": true, "sort_order": 4, "amenity_ids": [1, 3, 9],
 *   "translations": { "es": {"name": "…", "short_description": "…", "description": "…", "bed_description": "…"}, "en": {…}, "de": {…} }
 * }
 */
class RoomTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la ruta ya exige ser administrador
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('slug'))) {
            $this->merge(['slug' => strtolower(trim($this->input('slug')))]);
        }
    }

    public function rules(): array
    {
        $id = $this->route('roomType')?->id;

        $rules = [
            // Solo minúsculas, números y guiones: se usa en la URL (/habitaciones/suite-atardecer).
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('room_types', 'slug')->ignore($id)],
            'capacity' => ['required', 'integer', 'min:1', 'max:10'],
            'size_m2' => ['required', 'integer', 'min:5', 'max:500'],
            'base_price' => ['required', 'numeric', 'min:1', 'max:99999'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'amenity_ids' => ['array'],
            'amenity_ids.*' => ['integer', 'distinct', 'exists:amenities,id'],
            'translations' => ['required', 'array'],
        ];

        foreach (config('hotel.locales') as $locale) {
            $rules["translations.$locale"] = ['required', 'array'];
            $rules["translations.$locale.name"] = ['required', 'string', 'max:100'];
            $rules["translations.$locale.short_description"] = ['required', 'string', 'max:255'];
            $rules["translations.$locale.description"] = ['required', 'string', 'max:3000'];
            $rules["translations.$locale.bed_description"] = ['required', 'string', 'max:100'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        $names = ['es' => 'español', 'en' => 'inglés', 'de' => 'alemán'];
        $fields = ['name' => 'el nombre', 'short_description' => 'la descripción corta', 'description' => 'la descripción', 'bed_description' => 'la cama'];
        $attributes = [
            'slug' => 'el identificador (slug)', 'capacity' => 'la capacidad', 'size_m2' => 'los m²',
            'base_price' => 'el precio base', 'sort_order' => 'el orden', 'amenity_ids.*' => 'el servicio',
        ];
        foreach ($names as $locale => $language) {
            foreach ($fields as $field => $label) {
                $attributes["translations.$locale.$field"] = "$label ($language)";
            }
        }

        return $attributes;
    }
}
