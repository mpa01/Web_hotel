<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\ReservationStatus;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Crear y cancelar reservas.
 *
 * La regla más importante: nunca dos reservas de la misma habitación en las
 * mismas noches. Para que dos clientes que reservan a la vez no se cuelen
 * mutuamente, todo ocurre dentro de una transacción que bloquea las filas de
 * las habitaciones elegidas (SELECT … FOR UPDATE) y vuelve a comprobar que
 * siguen libres justo antes de guardar.
 */
class ReservationService
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly PricingService $pricing,
        private readonly CancellationPolicy $cancellation,
    ) {}

    /**
     * Crea una reserva pendiente de pago que retiene las habitaciones 15 minutos.
     *
     * @param  array{check_in: string, check_out: string, rooms: array<int, array{room_id: int, guests: int}>, special_requests?: string|null}  $data
     *
     * @throws ValidationException si alguna habitación ya no está libre o no caben los huéspedes.
     */
    public function create(User $user, array $data): Reservation
    {
        $checkIn = CarbonImmutable::parse($data['check_in']);
        $checkOut = CarbonImmutable::parse($data['check_out']);
        $requested = collect($data['rooms'])->keyBy('room_id');

        return DB::transaction(function () use ($user, $data, $checkIn, $checkOut, $requested) {
            // 1. Bloquea las habitaciones pedidas hasta que termine la transacción.
            $rooms = Room::query()
                ->whereIn('id', $requested->keys())
                ->with('roomType')
                ->orderBy('id')                 // siempre en el mismo orden: evita interbloqueos
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // 2. Con el bloqueo puesto, vuelve a comprobar cuáles siguen libres.
            $free = $this->availability
                ->freeRoomsQuery($checkIn->toDateString(), $checkOut->toDateString())
                ->whereIn('id', $requested->keys())
                ->pluck('id')
                ->all();

            $this->ensureRoomsBookable($rooms, $requested, $free);

            // 3. Calcula el precio de cada habitación noche a noche.
            $lines = $rooms->map(function (Room $room) use ($requested, $checkIn, $checkOut) {
                $quote = $this->pricing->quote($room->roomType, $checkIn, $checkOut);

                return [
                    'room_id' => $room->id,
                    'room_type_id' => $room->room_type_id,
                    'guests' => (int) $requested[$room->id]['guests'],
                    'price_total' => $quote['total'],
                    'nightly_prices' => $quote['nights'],
                ];
            })->values();

            $totalCents = $lines->sum(fn ($l) => (int) round(((float) $l['price_total']) * 100));

            // 4. Guarda la reserva y sus habitaciones.
            $reservation = Reservation::create([
                'code' => Reservation::generateCode(),
                'user_id' => $user->id,
                'check_in' => $checkIn->toDateString(),
                'check_out' => $checkOut->toDateString(),
                'guests' => $lines->sum('guests'),
                'status' => ReservationStatus::PendingPayment,
                'total_amount' => PricingService::fromCents($totalCents),
                'penalty_amount' => '0.00',
                'refunded_amount' => '0.00',
                'locale' => app()->getLocale(),
                'special_requests' => $data['special_requests'] ?? null,
                'expires_at' => now()->addMinutes(config('hotel.pending_hold_minutes')),
            ]);
            $reservation->rooms()->createMany($lines->all());

            return $reservation->load('rooms.room', 'rooms.roomType.translations');
        });
    }

    /**
     * Cancela una reserva aplicando la política de cancelación. Si estaba
     * pagada, registra el reembolso (100 % o 75 % según el plazo).
     *
     * @throws ValidationException si ya no se puede cancelar.
     */
    public function cancel(Reservation $reservation): Reservation
    {
        return $this->doCancel($reservation, byAdmin: false, fullRefund: false);
    }

    /**
     * Cancelación desde el panel. El admin puede cancelar en cualquier momento
     * (también pasada la hora de llegada) y elige el reembolso: el de la
     * política o el 100 % (p. ej. si cancela el hotel).
     */
    public function cancelByAdmin(Reservation $reservation, bool $fullRefund): Reservation
    {
        return $this->doCancel($reservation, byAdmin: true, fullRefund: $fullRefund);
    }

    /**
     * Cambio de estado desde el panel, respetando ReservationStatus::allowedTransitions().
     * Para cancelar se usa cancelByAdmin().
     *
     * @throws ValidationException si el cambio no está permitido.
     */
    public function changeStatus(Reservation $reservation, ReservationStatus $next): Reservation
    {
        return DB::transaction(function () use ($reservation, $next) {
            $reservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            if (! $reservation->status->canTransitionTo($next)) {
                throw ValidationException::withMessages(['status' => __('messages.invalid_transition', [
                    'from' => __('messages.status.'.$reservation->status->value),
                    'to' => __('messages.status.'.$next->value),
                ])]);
            }

            // El check-in y el «no presentado» solo tienen sentido a partir del día de llegada.
            if (in_array($next, [ReservationStatus::CheckedIn, ReservationStatus::NoShow], true) && ! $this->arrivalDayReached($reservation)) {
                throw ValidationException::withMessages(['status' => __('messages.before_arrival')]);
            }

            if ($next === ReservationStatus::Confirmed) {
                // Confirmar a mano una pendiente (p. ej. pagó en recepción). Si su retención
                // ya caducó, alguien podría haber reservado esas habitaciones mientras tanto.
                $taken = $this->availability->roomsTakenByOthers($reservation);
                if ($taken) {
                    throw ValidationException::withMessages(['status' => __('messages.rooms_taken', ['numbers' => implode(', ', $taken)])]);
                }
                $reservation->confirmed_at = now();
                $reservation->expires_at = null;
            }

            $reservation->status = $next;
            $reservation->save();

            return $reservation;
        });
    }

    /** ¿Ha llegado ya (hora de Madrid) el día de entrada de la reserva? */
    public function arrivalDayReached(Reservation $reservation): bool
    {
        return CarbonImmutable::now(config('hotel.timezone'))->toDateString() >= $reservation->check_in->toDateString();
    }

    private function doCancel(Reservation $reservation, bool $byAdmin, bool $fullRefund): Reservation
    {
        return DB::transaction(function () use ($reservation, $byAdmin, $fullRefund) {
            // Relee la reserva bloqueada: evita cancelar dos veces con dos clics seguidos.
            $reservation = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);
            $quote = $this->cancellation->quote($reservation);

            $allowed = $byAdmin
                ? $reservation->status->canTransitionTo(ReservationStatus::Cancelled)
                : $quote['cancellable'];
            if (! $allowed) {
                throw ValidationException::withMessages(['reservation' => __('messages.cannot_cancel')]);
            }

            if ($fullRefund) {
                $quote['penalty'] = '0.00';
                $quote['refund'] = $quote['paid'];
            }

            if ((float) $quote['refund'] > 0) {
                $this->recordRefund($reservation, $quote['refund']);
            }

            $reservation->update([
                'status' => ReservationStatus::Cancelled,
                'penalty_amount' => $quote['penalty'],
                'refunded_amount' => $quote['refund'],
                'cancelled_at' => now(),
                'expires_at' => null,
            ]);

            return $reservation->load('rooms.room', 'rooms.roomType.translations', 'payments');
        });
    }

    /**
     * Comprueba cada habitación pedida: que existe, que está libre y que caben
     * los huéspedes indicados. Reúne todos los problemas en un único error.
     *
     * @param  Collection<int, Room>  $rooms
     * @param  Collection<int, array{room_id: int, guests: int}>  $requested
     * @param  array<int, int>  $free
     */
    private function ensureRoomsBookable(Collection $rooms, Collection $requested, array $free): void
    {
        $errors = [];

        foreach ($requested->values() as $i => $line) {
            $room = $rooms->get($line['room_id']);

            if (! $room || ! in_array((int) $room->id, array_map('intval', $free), true)) {
                $errors["rooms.$i.room_id"] = __('messages.room_unavailable', ['number' => $room?->number ?? '?']);
            } elseif ((int) $line['guests'] > $room->roomType->capacity) {
                $errors["rooms.$i.guests"] = __('messages.room_capacity', [
                    'number' => $room->number,
                    'max' => $room->roomType->capacity,
                ]);
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Movimiento de reembolso simulado (en la fase 5 lo hará la pasarela de pago).
     * Se devuelve a la misma tarjeta del cobro original.
     */
    private function recordRefund(Reservation $reservation, string $amount): Payment
    {
        $charge = $reservation->payments()
            ->where('type', PaymentType::Charge->value)
            ->where('status', PaymentStatus::Succeeded->value)
            ->latest('id')
            ->first();

        return $reservation->payments()->create([
            'type' => PaymentType::Refund,
            'status' => PaymentStatus::Succeeded,
            'amount' => $amount,
            'card_brand' => $charge?->card_brand,
            'card_last4' => $charge?->card_last4,
            'reference' => 'SIM-'.Str::upper(Str::random(16)),
        ]);
    }
}
