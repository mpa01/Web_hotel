<?php

namespace App\Http\Resources;

use App\Enums\ReservationStatus;
use App\Models\ReservationRoom;
use App\Services\CancellationPolicy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Reserva tal como la ve el cliente en «Mis reservas».
 *
 * @mixin \App\Models\Reservation
 */
class ReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $policy = app(CancellationPolicy::class);

        // Una pendiente de pago cuya retención ha pasado ya no ocupa habitaciones.
        $expired = $this->status === ReservationStatus::PendingPayment
            && $this->expires_at !== null
            && $this->expires_at->isPast();

        return [
            'code' => $this->code,
            'status' => $this->status->value,
            'is_expired' => $expired,
            'check_in' => $this->check_in->toDateString(),
            'check_out' => $this->check_out->toDateString(),
            'check_in_time' => config('hotel.check_in_time'),
            'check_out_time' => config('hotel.check_out_time'),
            'nights' => $this->nights(),
            'guests' => $this->guests,
            'total_amount' => $this->total_amount,
            'penalty_amount' => $this->penalty_amount,
            'refunded_amount' => $this->refunded_amount,
            'currency' => config('hotel.currency'),
            'special_requests' => $this->special_requests,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'can_cancel' => $policy->canCancel($this->resource),
            'free_cancellation_until' => $policy->freeUntil($this->resource)->toIso8601String(),
            'rooms' => $this->whenLoaded('rooms', fn () => $this->rooms->map(fn (ReservationRoom $line) => [
                'number' => $line->room->number,
                'floor' => $line->room->floor,
                'room_type' => [
                    'slug' => $line->roomType->slug,
                    'name' => $line->roomType->translated('name'),
                ],
                'guests' => $line->guests,
                'price_total' => $line->price_total,
                'nightly' => $line->nightly_prices,
            ])),
            'user' => $this->when($request->user()?->isAdmin(), fn () => new UserResource($this->user)),
        ];
    }
}
