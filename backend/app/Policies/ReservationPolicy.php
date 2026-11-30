<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Quién puede ver o cancelar una reserva: su propietario o un administrador.
 *
 * A un cliente que intenta abrir la reserva de otro se le responde 404 (no 403),
 * para no confirmar siquiera que ese código existe.
 * Laravel encuentra esta clase sola por su nombre (Reservation → ReservationPolicy).
 */
class ReservationPolicy
{
    public function view(User $user, Reservation $reservation): Response
    {
        return $this->ownerOrAdmin($user, $reservation);
    }

    public function cancel(User $user, Reservation $reservation): Response
    {
        return $this->ownerOrAdmin($user, $reservation);
    }

    /** Pagar: solo el propio cliente (el admin confirma a mano desde el panel si paga en recepción). */
    public function pay(User $user, Reservation $reservation): Response
    {
        return (int) $reservation->user_id === (int) $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    private function ownerOrAdmin(User $user, Reservation $reservation): Response
    {
        return $user->isAdmin() || (int) $reservation->user_id === (int) $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
