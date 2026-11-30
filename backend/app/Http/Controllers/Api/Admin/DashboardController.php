<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Room;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

/**
 * Portada del panel: resumen del día (hora de Madrid).
 */
class DashboardController extends Controller
{
    /** GET /api/admin/dashboard */
    public function __invoke(AvailabilityService $availability): JsonResponse
    {
        $today = CarbonImmutable::now(config('hotel.timezone'))->toDateString();
        $tomorrow = CarbonImmutable::parse($today)->addDay()->toDateString();

        $active = [ReservationStatus::Confirmed->value, ReservationStatus::CheckedIn->value];

        // Llegadas de hoy: confirmadas (aún sin check-in) o ya en curso.
        $arrivals = Reservation::query()->whereDate('check_in', $today)
            ->whereIn('status', $active)->with('user:id,name', 'rooms.room:id,number')->orderBy('code')->get();

        // Salidas de hoy: en curso o confirmadas que terminan hoy.
        $departures = Reservation::query()->whereDate('check_out', $today)
            ->whereIn('status', $active)->with('user:id,name', 'rooms.room:id,number')->orderBy('code')->get();

        $pending = Reservation::query()->occupying()
            ->where('status', ReservationStatus::PendingPayment->value)
            ->with('user:id,name', 'rooms.room:id,number')->orderBy('expires_at')->get();

        // Ocupación de esta noche: habitaciones activas que no están libres.
        $activeRooms = Room::query()->active()->count();
        $free = $availability->freeRoomsQuery($today, $tomorrow)->count();

        $row = fn (Reservation $r) => [
            'code' => $r->code,
            'status' => $r->status->value,
            'customer' => $r->user->name,
            'check_in' => $r->check_in->toDateString(),
            'check_out' => $r->check_out->toDateString(),
            'guests' => $r->guests,
            'rooms' => $r->rooms->map(fn ($l) => $l->room->number)->values(),
            'expires_at' => $r->expires_at?->toIso8601String(),
        ];

        return response()->json([
            'today' => $today,
            'occupancy' => [
                'rooms' => $activeRooms,
                'occupied' => $activeRooms - $free,
                'percent' => $activeRooms ? round(($activeRooms - $free) * 100 / $activeRooms) : 0,
            ],
            'arrivals' => $arrivals->map($row),
            'departures' => $departures->map($row),
            'pending' => $pending->map($row),
        ]);
    }
}
