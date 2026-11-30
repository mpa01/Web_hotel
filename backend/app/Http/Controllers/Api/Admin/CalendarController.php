<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\DateBlock;
use App\Models\Reservation;
use App\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Datos del calendario de ocupación (planning): habitaciones en filas y días
 * en columnas. El panel dibuja la cuadrícula con estos datos.
 */
class CalendarController extends Controller
{
    public const MAX_DAYS = 62;

    /** GET /api/admin/calendar?from=2027-07-01&days=14&room_type_id= */
    public function __invoke(Request $request): JsonResponse
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'days' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_DAYS],
            'room_type_id' => ['nullable', 'integer', 'exists:room_types,id'],
        ]);

        $from = CarbonImmutable::parse($request->input('from', now(config('hotel.timezone'))->toDateString()));
        $days = (int) $request->input('days', 14);
        $to = $from->addDays($days); // exclusivo: el rango son las noches from … to-1
        $typeId = $request->integer('room_type_id') ?: null;

        $rooms = Room::query()
            ->with('roomType.translations')
            ->when($typeId, fn ($q) => $q->where('room_type_id', $typeId))
            ->orderBy('number')
            ->get();

        // Reservas que tocan el rango. No se muestran canceladas ni pendientes caducadas.
        $reservations = Reservation::query()
            ->overlapping($from->toDateString(), $to->toDateString())
            ->where('status', '!=', ReservationStatus::Cancelled->value)
            ->where(fn ($q) => $q->where('status', '!=', ReservationStatus::PendingPayment->value)->orWhere('expires_at', '>', now()))
            ->with('user:id,name', 'rooms:id,reservation_id,room_id')
            ->get();

        $blocks = DateBlock::query()
            ->overlappingStay($from->toDateString(), $to->toDateString())
            ->get();

        return response()->json([
            'from' => $from->toDateString(),
            'days' => $days,
            'rooms' => $rooms->map(fn (Room $r) => [
                'id' => $r->id,
                'number' => $r->number,
                'floor' => $r->floor,
                'is_active' => $r->is_active,
                'room_type' => $r->roomType->translated('name', 'es'),
            ]),
            // Una entrada por habitación reservada (una reserva de 2 habitaciones da 2 barras).
            'stays' => $reservations->flatMap(fn (Reservation $res) => $res->rooms->map(fn ($line) => [
                'room_id' => $line->room_id,
                'code' => $res->code,
                'status' => $res->status->value,
                'customer' => $res->user->name,
                'check_in' => $res->check_in->toDateString(),
                'check_out' => $res->check_out->toDateString(),
            ]))->values(),
            'blocks' => $blocks->map(fn (DateBlock $b) => [
                'room_id' => $b->room_id, // null = todo el hotel
                'start_date' => $b->start_date->toDateString(),
                'end_date' => $b->end_date->toDateString(),
                'reason' => $b->reason,
            ]),
        ]);
    }
}
