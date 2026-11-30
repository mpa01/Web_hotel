<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AvailabilityRequest;
use App\Http\Requests\FreeRoomsRequest;
use App\Http\Resources\RoomTypeResource;
use App\Models\Room;
use App\Models\RoomType;
use App\Services\AvailabilityService;
use App\Services\PricingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

/**
 * Búsqueda de disponibilidad, en dos pasos (como acordamos en el flujo de reserva):
 *   1. /api/availability                → qué tipos tienen hueco y cuánto cuestan;
 *   2. /api/availability/{slug}/rooms   → qué habitaciones concretas de ese tipo están libres.
 */
class AvailabilityController extends Controller
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly PricingService $pricing,
    ) {}

    /**
     * GET /api/availability?check_in=2027-07-01&check_out=2027-07-05&guests=2&rooms=1
     *
     * Con 1 habitación solo salen los tipos donde caben todos los huéspedes.
     * Con varias, salen todos los tipos con hueco: el cliente reparte después
     * los huéspedes entre las habitaciones que elija.
     */
    public function search(AvailabilityRequest $request): JsonResponse
    {
        [$in, $out] = [$request->input('check_in'), $request->input('check_out')];
        $guests = (int) $request->input('guests');
        $rooms = $request->roomsCount();

        $freeByType = $this->availability->freeCountByType($in, $out);

        $types = RoomType::query()
            ->active()
            ->whereIn('id', array_keys($freeByType))
            ->when($rooms === 1, fn ($q) => $q->where('capacity', '>=', $guests))
            ->with(['translations', 'images', 'amenities.translations'])
            ->orderBy('sort_order')
            ->get();

        $checkIn = CarbonImmutable::parse($in);
        $checkOut = CarbonImmutable::parse($out);

        $results = $types->map(function (RoomType $type) use ($request, $freeByType, $checkIn, $checkOut) {
            $quote = $this->pricing->quote($type, $checkIn, $checkOut);

            return [
                ...(new RoomTypeResource($type))->toArray($request),
                'available_rooms' => $freeByType[$type->id],
                'price_total' => $quote['total'],      // por habitación, toda la estancia
                'nightly' => $quote['nights'],
            ];
        })->values();

        return response()->json([
            'search' => [
                'check_in' => $in,
                'check_out' => $out,
                'nights' => $checkIn->diffInDays($checkOut),
                'guests' => $guests,
                'rooms' => $rooms,
            ],
            'hotel_closed' => $this->availability->hotelBlocked($in, $out),
            // ¿Quedan, entre todos los tipos, tantas habitaciones libres como pide el cliente?
            'enough_rooms' => array_sum($freeByType) >= $rooms,
            'room_types' => $results,
        ]);
    }

    /** GET /api/availability/{slug}/rooms?check_in&check_out */
    public function rooms(FreeRoomsRequest $request, string $slug): JsonResponse
    {
        $type = RoomType::query()->active()->where('slug', $slug)->with('translations')->firstOrFail();
        [$in, $out] = [$request->input('check_in'), $request->input('check_out')];

        $quote = $this->pricing->quote($type, CarbonImmutable::parse($in), CarbonImmutable::parse($out));

        return response()->json([
            'room_type' => [
                'id' => $type->id,
                'slug' => $type->slug,
                'name' => $type->translated('name'),
                'capacity' => $type->capacity,
            ],
            'price_total' => $quote['total'],
            'nightly' => $quote['nights'],
            'rooms' => $this->availability->freeRoomsOfType($type, $in, $out)
                ->map(fn (Room $room) => [
                    'id' => $room->id,
                    'number' => $room->number,
                    'floor' => $room->floor,
                    'notes' => $room->notes,
                ])->values(),
        ]);
    }
}
