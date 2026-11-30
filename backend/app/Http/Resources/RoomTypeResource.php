<?php

namespace App\Http\Resources;

use App\Models\RoomTypeImage;
use App\Models\SeasonPrice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Tipo de habitación con los textos en el idioma de la petición.
 *
 * Campos opcionales según lo que haya cargado el controlador:
 *   - from_price: precio más bajo por noche (base o temporadas futuras), «desde X €»;
 *   - images y amenities: detalle del tipo.
 *
 * @mixin \App\Models\RoomType
 */
class RoomTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $cover = $this->whenLoaded('images', fn () => $this->images->first()?->url);

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->translated('name'),
            'short_description' => $this->translated('short_description'),
            'description' => $this->translated('description'),
            'bed_description' => $this->translated('bed_description'),
            'capacity' => $this->capacity,
            'size_m2' => $this->size_m2,
            'base_price' => $this->base_price,
            'from_price' => $this->whenLoaded('seasonPrices', fn () => $this->fromPrice()),
            'cover_url' => $cover,
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn (RoomTypeImage $i) => [
                'url' => $i->url,
                'is_cover' => $i->is_cover,
            ])),
            'amenities' => AmenityResource::collection($this->whenLoaded('amenities')),
        ];
    }

    /** Precio mínimo por noche entre el precio base y los de temporada cargados. */
    private function fromPrice(): string
    {
        $prices = $this->seasonPrices
            ->map(fn (SeasonPrice $p) => (float) $p->price_per_night)
            ->push((float) $this->base_price);

        return number_format($prices->min(), 2, '.', '');
    }
}
