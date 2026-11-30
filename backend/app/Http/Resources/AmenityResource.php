<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Servicio incluido, con el nombre en el idioma de la petición.
 *
 * @mixin \App\Models\Amenity
 */
class AmenityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'icon' => $this->icon,
            'name' => $this->translated('name'),
        ];
    }
}
