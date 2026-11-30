<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoomRequest;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * CRUD de habitaciones físicas.
 */
class RoomController extends Controller
{
    /** GET /api/admin/rooms?room_type_id= */
    public function index(Request $request): JsonResponse
    {
        $rooms = Room::query()
            ->with('roomType.translations')
            ->withCount('reservationRooms')
            ->when($request->integer('room_type_id'), fn ($q, $id) => $q->where('room_type_id', $id))
            ->orderBy('number')
            ->get();

        return response()->json($rooms->map(fn (Room $r) => $this->present($r)));
    }

    /** POST /api/admin/rooms */
    public function store(RoomRequest $request): JsonResponse
    {
        $room = Room::create($request->validated());

        return response()->json($this->present($room->load('roomType.translations')->loadCount('reservationRooms')), 201);
    }

    /** PUT /api/admin/rooms/{id} */
    public function update(RoomRequest $request, Room $room): JsonResponse
    {
        $room->update($request->validated());

        return response()->json($this->present($room->load('roomType.translations')->loadCount('reservationRooms')));
    }

    /**
     * DELETE /api/admin/rooms/{id}
     * No se puede borrar una habitación con reservas (la clave foránea es «restrict»):
     * para retirarla, se desactiva.
     */
    public function destroy(Room $room): Response
    {
        if ($room->reservationRooms()->exists()) {
            throw ValidationException::withMessages([
                'room' => "La habitación {$room->number} tiene reservas y no se puede borrar. Desactívala para que no se pueda reservar.",
            ]);
        }

        $room->delete();

        return response()->noContent();
    }

    private function present(Room $r): array
    {
        return [
            'id' => $r->id,
            'number' => $r->number,
            'floor' => $r->floor,
            'notes' => $r->notes,
            'is_active' => $r->is_active,
            'room_type_id' => $r->room_type_id,
            'room_type_name' => $r->roomType->translated('name', 'es'),
            'reservations_count' => $r->reservation_rooms_count,
        ];
    }
}
