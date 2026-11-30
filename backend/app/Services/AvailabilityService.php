<?php

namespace App\Services;

use App\Models\DateBlock;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Qué habitaciones están libres para una estancia [checkIn, checkOut).
 *
 * Una habitación está libre si:
 *   - está activa y su tipo también;
 *   - no tiene reservas que ocupen alguna de esas noches (confirmadas, en curso
 *     o pendientes de pago sin caducar → Reservation::occupying());
 *   - no tiene un bloqueo propio en esas noches;
 *   - y no hay un bloqueo de todo el hotel en esas noches.
 */
class AvailabilityService
{
    /**
     * Consulta de habitaciones libres. Se puede filtrar por tipo y encadenar
     * más condiciones (p. ej. lockForUpdate() al reservar).
     */
    public function freeRoomsQuery(string $checkIn, string $checkOut, ?int $roomTypeId = null): Builder
    {
        $query = Room::query()
            ->active()
            ->whereHas('roomType', fn (Builder $q) => $q->active())
            ->whereDoesntHave('reservationRooms.reservation', fn (Builder $q) => $q
                ->occupying()
                ->overlapping($checkIn, $checkOut))
            ->whereDoesntHave('dateBlocks', fn (Builder $q) => $q->overlappingStay($checkIn, $checkOut))
            ->when($roomTypeId, fn (Builder $q) => $q->where('room_type_id', $roomTypeId));

        // Con el hotel entero bloqueado no hay ninguna habitación libre.
        if ($this->hotelBlocked($checkIn, $checkOut)) {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    /** ¿Hay un bloqueo de todo el hotel (room_id NULL) en alguna noche de la estancia? */
    public function hotelBlocked(string $checkIn, string $checkOut): bool
    {
        return DateBlock::query()
            ->whereNull('room_id')
            ->overlappingStay($checkIn, $checkOut)
            ->exists();
    }

    /**
     * Habitaciones libres de un tipo, ordenadas por número.
     *
     * @return Collection<int, Room>
     */
    public function freeRoomsOfType(RoomType $type, string $checkIn, string $checkOut): Collection
    {
        return $this->freeRoomsQuery($checkIn, $checkOut, $type->id)->orderBy('number')->get();
    }

    /**
     * Números de las habitaciones de una reserva que OTRAS reservas activas ocupan
     * en sus mismas noches. Se usa al confirmar a mano una reserva pendiente.
     *
     * @return array<int, string>
     */
    public function roomsTakenByOthers(\App\Models\Reservation $reservation): array
    {
        $in = $reservation->check_in->toDateString();
        $out = $reservation->check_out->toDateString();

        return Room::query()
            ->whereIn('id', $reservation->rooms()->pluck('room_id'))
            ->whereHas('reservationRooms.reservation', fn (Builder $q) => $q
                ->whereKeyNot($reservation->id)
                ->occupying()
                ->overlapping($in, $out))
            ->orderBy('number')
            ->pluck('number')
            ->all();
    }

    /**
     * Número de habitaciones libres por tipo: [room_type_id => cantidad].
     *
     * @return array<int, int>
     */
    public function freeCountByType(string $checkIn, string $checkOut): array
    {
        return $this->freeRoomsQuery($checkIn, $checkOut)
            ->selectRaw('room_type_id, COUNT(*) AS free')
            ->groupBy('room_type_id')
            ->pluck('free', 'room_type_id')
            ->map(fn ($n) => (int) $n)
            ->all();
    }
}
