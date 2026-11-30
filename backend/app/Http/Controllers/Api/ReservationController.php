<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PayReservationRequest;
use App\Http\Requests\StoreReservationRequest;
use App\Rules\CardNumber;
use App\Http\Resources\ReservationResource;
use App\Models\Reservation;
use App\Services\CancellationPolicy;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Reservas del cliente conectado: crear, listar, ver y cancelar.
 * El código de la reserva (AIH-XXXXXX) identifica cada reserva en la URL.
 */
class ReservationController extends Controller
{
    public function __construct(
        private readonly ReservationService $reservations,
        private readonly CancellationPolicy $cancellation,
    ) {}

    /** GET /api/reservations — «Mis reservas», las próximas primero. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $list = $request->user()->reservations()
            ->with('rooms.room', 'rooms.roomType.translations')
            ->orderByDesc('check_in')
            ->get();

        return ReservationResource::collection($list);
    }

    /** POST /api/reservations — crea la reserva pendiente de pago (15 min para pagar). */
    public function store(StoreReservationRequest $request): JsonResponse
    {
        $reservation = $this->reservations->create($request->user(), $request->validated());

        return (new ReservationResource($reservation))->response()->setStatusCode(201);
    }

    /** GET /api/reservations/{code} */
    public function show(Reservation $reservation): ReservationResource
    {
        Gate::authorize('view', $reservation);

        return new ReservationResource($reservation->load('rooms.room', 'rooms.roomType.translations'));
    }

    /** GET /api/reservations/{code}/cancellation-quote — cuánto se devolvería si cancela ahora. */
    public function cancellationQuote(Reservation $reservation): JsonResponse
    {
        Gate::authorize('cancel', $reservation);

        return response()->json($this->cancellation->quote($reservation));
    }

    /**
     * POST /api/reservations/{code}/pay — pago con la pasarela simulada.
     * Si la tarjeta es rechazada responde 422 (errors.number) y se puede reintentar.
     */
    public function pay(PayReservationRequest $request, Reservation $reservation): ReservationResource
    {
        Gate::authorize('pay', $reservation);

        return new ReservationResource(
            $this->reservations->pay($reservation, CardNumber::digits($request->input('number')))
        );
    }

    /** POST /api/reservations/{code}/cancel */
    public function cancel(Reservation $reservation): ReservationResource
    {
        Gate::authorize('cancel', $reservation);

        return new ReservationResource($this->reservations->cancel($reservation));
    }
}
