<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoomTypeResource;
use App\Models\RoomType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Catálogo público de tipos de habitación (listado y detalle).
 */
class RoomTypeController extends Controller
{
    /** GET /api/room-types */
    public function index(): AnonymousResourceCollection
    {
        $types = RoomType::query()
            ->active()
            ->with($this->relations())
            ->orderBy('sort_order')
            ->get();

        return RoomTypeResource::collection($types);
    }

    /** GET /api/room-types/{slug} */
    public function show(string $slug): RoomTypeResource
    {
        $type = RoomType::query()
            ->active()
            ->where('slug', $slug)
            ->with($this->relations())
            ->firstOrFail();

        return new RoomTypeResource($type);
    }

    /**
     * Relaciones que necesita el catálogo. Para el «desde X €» solo cuentan
     * las temporadas que aún no han terminado.
     */
    private function relations(): array
    {
        $today = now(config('hotel.timezone'))->toDateString();

        return [
            'translations',
            'images',
            'amenities.translations',
            'seasonPrices' => fn ($q) => $q->whereHas('season', fn (Builder $s) => $s->whereDate('end_date', '>=', $today)),
        ];
    }
}
