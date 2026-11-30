<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DateBlockRequest;
use App\Models\DateBlock;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Bloqueos de fechas: de una habitación o de todo el hotel.
 */
class DateBlockController extends Controller
{
    /** GET /api/admin/date-blocks?past=1 — por defecto, los que aún no han terminado. */
    public function index(Request $request): JsonResponse
    {
        $blocks = DateBlock::query()
            ->with('room:id,number', 'creator:id,name')
            ->unless($request->boolean('past'), fn ($q) => $q->whereDate('end_date', '>=', now(config('hotel.timezone'))->toDateString()))
            ->orderBy('start_date')
            ->get();

        return response()->json($blocks->map(fn (DateBlock $b) => $this->present($b)));
    }

    /**
     * POST /api/admin/date-blocks
     * Si hay reservas activas en esas noches, responde 409 con la lista; el panel
     * las enseña y, si el admin confirma, repite la petición con confirm=true.
     * El bloqueo no cancela esas reservas: se gestionan aparte.
     */
    public function store(DateBlockRequest $request): JsonResponse
    {
        $data = $request->validated();
        $affected = $this->affectedReservations($data['room_id'] ?? null, $data['start_date'], $data['end_date']);

        if ($affected->isNotEmpty() && ! $request->boolean('confirm')) {
            return response()->json([
                'message' => 'Hay reservas en esas fechas. Confirma para bloquear igualmente.',
                'affected' => $affected,
            ], 409);
        }

        $block = DateBlock::create([
            'room_id' => $data['room_id'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'reason' => $data['reason'],
            'created_by' => $request->user()->id,
        ]);

        return response()->json($this->present($block->load('room:id,number', 'creator:id,name')), 201);
    }

    /** DELETE /api/admin/date-blocks/{id} */
    public function destroy(DateBlock $dateBlock): Response
    {
        $dateBlock->delete();

        return response()->noContent();
    }

    /**
     * Reservas activas (confirmadas, en curso o pendientes sin caducar) que tienen
     * alguna noche dentro del bloqueo [start, end]. Sin habitación = todo el hotel.
     */
    private function affectedReservations(?int $roomId, string $start, string $end)
    {
        // El bloqueo cubre las noches start…end; equivale a una estancia [start, end+1).
        $checkOut = CarbonImmutable::parse($end)->addDay()->toDateString();

        return Reservation::query()
            ->occupying()
            ->overlapping($start, $checkOut)
            ->when($roomId, fn ($q) => $q->whereHas('rooms', fn (Builder $r) => $r->where('room_id', $roomId)))
            ->with('user:id,name', 'rooms.room:id,number')
            ->orderBy('check_in')
            ->get()
            ->map(fn (Reservation $r) => [
                'code' => $r->code,
                'customer' => $r->user->name,
                'check_in' => $r->check_in->toDateString(),
                'check_out' => $r->check_out->toDateString(),
                'status' => $r->status->value,
                'rooms' => $r->rooms->map(fn ($l) => $l->room->number)->values(),
            ]);
    }

    private function present(DateBlock $b): array
    {
        return [
            'id' => $b->id,
            'room_id' => $b->room_id,
            'room_number' => $b->room?->number,
            'whole_hotel' => $b->isWholeHotel(),
            'start_date' => $b->start_date->toDateString(),
            'end_date' => $b->end_date->toDateString(),
            'reason' => $b->reason,
            'created_by' => $b->creator?->name,
        ];
    }
}
