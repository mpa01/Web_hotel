<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Subida de una foto de un tipo de habitación.
 * Solo JPG, PNG o WebP, de 4 MB como máximo y al menos 600 px de ancho.
 * (No se aceptan SVG subidos: pueden llevar scripts.)
 */
class ImageUploadRequest extends FormRequest
{
    public const MAX_KB = 4096;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_KB, 'dimensions:min_width=600,min_height=400'],
            'is_cover' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['image.dimensions' => 'La imagen debe medir al menos 600 × 400 píxeles.'];
    }

    public function attributes(): array
    {
        return ['image' => 'la imagen'];
    }
}
