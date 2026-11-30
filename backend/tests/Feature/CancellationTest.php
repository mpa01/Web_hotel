<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/**
 * Política de cancelación: gratis hasta 72 h antes de las 13:00 (Madrid)
 * del día de llegada; después, penalización del 25 %.
 *
 * Ejemplo con llegada el 10/07/2027:
 *   llegada  = 10/07/2027 13:00 Madrid = 11:00 UTC (horario de verano, UTC+2)
 *   límite   = 07/07/2027 13:00 Madrid = 11:00 UTC
 */
class CancellationTest extends TestCase
{
    private const CHECK_IN = '2027-07-10';
    private const LIMIT_UTC = '2027-07-07 11:00:00';

    /** Reserva confirmada y pagada de 400 € con su cobro. */
    private function paidReservation(): Reservation
    {
        $room = $this->makeRoom($this->makeType(), '101');
        $reservation = $this->makeReservation($this->makeUser(), $room, self::CHECK_IN, '2027-07-14');

        $reservation->payments()->create([
            'type' => PaymentType::Charge, 'status' => PaymentStatus::Succeeded, 'amount' => '400.00',
            'card_brand' => 'Visa', 'card_last4' => '4242', 'reference' => 'SIM-CHARGE-1',
        ]);

        return $reservation;
    }

    private function at(string $utc): void
    {
        $this->travelTo(CarbonImmutable::parse($utc, 'UTC'));
    }

    public function test_un_segundo_antes_del_limite_se_devuelve_todo(): void
    {
        $reservation = $this->paidReservation();
        $this->at('2027-07-07 10:59:59');

        $this->actingAs($reservation->user)->getJson("/api/reservations/{$reservation->code}/cancellation-quote")
            ->assertOk()
            ->assertJson(['cancellable' => true, 'free' => true, 'penalty' => '0.00', 'refund' => '400.00'])
            ->assertJsonPath('free_until', '2027-07-07T13:00:00+02:00');

        $this->actingAs($reservation->user)->postJson("/api/reservations/{$reservation->code}/cancel")
            ->assertOk()
            ->assertJson(['status' => 'cancelled', 'penalty_amount' => '0.00', 'refunded_amount' => '400.00', 'can_cancel' => false]);

        $refund = $reservation->payments()->where('type', PaymentType::Refund->value)->sole();
        $this->assertSame('400.00', $refund->amount);
        $this->assertSame('4242', $refund->card_last4);   // a la misma tarjeta del cobro
    }

    public function test_justo_en_el_limite_todavia_es_gratis(): void
    {
        $reservation = $this->paidReservation();
        $this->at(self::LIMIT_UTC);

        $this->actingAs($reservation->user)->getJson("/api/reservations/{$reservation->code}/cancellation-quote")
            ->assertJson(['free' => true, 'refund' => '400.00']);
    }

    public function test_un_segundo_despues_del_limite_se_cobra_el_25_por_ciento(): void
    {
        $reservation = $this->paidReservation();
        $this->at('2027-07-07 11:00:01');

        $this->actingAs($reservation->user)->getJson("/api/reservations/{$reservation->code}/cancellation-quote")
            ->assertJson(['cancellable' => true, 'free' => false, 'penalty' => '100.00', 'refund' => '300.00']);

        $this->actingAs($reservation->user)->postJson("/api/reservations/{$reservation->code}/cancel")
            ->assertOk()
            ->assertJson(['status' => 'cancelled', 'penalty_amount' => '100.00', 'refunded_amount' => '300.00']);

        $this->assertSame('300.00', $reservation->payments()->where('type', PaymentType::Refund->value)->sole()->amount);
    }

    public function test_la_penalizacion_redondea_a_centimos(): void
    {
        $room = $this->makeRoom($this->makeType(), '101');
        $reservation = $this->makeReservation($this->makeUser(), $room, self::CHECK_IN, '2027-07-11', total: '123.45');
        $this->at('2027-07-09 08:00:00');

        // 25 % de 123,45 = 30,8625 → 30,86; se devuelven 92,59.
        $this->actingAs($reservation->user)->getJson("/api/reservations/{$reservation->code}/cancellation-quote")
            ->assertJson(['penalty' => '30.86', 'refund' => '92.59']);
    }

    public function test_una_pendiente_de_pago_se_cancela_sin_coste(): void
    {
        $room = $this->makeRoom($this->makeType(), '101');
        $this->at('2027-07-09 08:00:00');   // dentro de las 72 h, pero no había nada pagado
        $reservation = $this->makeReservation($this->makeUser(), $room, self::CHECK_IN, '2027-07-11', ReservationStatus::PendingPayment);

        $this->actingAs($reservation->user)->postJson("/api/reservations/{$reservation->code}/cancel")
            ->assertOk()->assertJson(['status' => 'cancelled', 'penalty_amount' => '0.00', 'refunded_amount' => '0.00']);

        $this->assertSame(0, $reservation->payments()->count());
    }

    public function test_no_se_cancela_despues_de_la_llegada_ni_dos_veces(): void
    {
        $reservation = $this->paidReservation();

        // Pasada la hora de llegada (13:00 Madrid = 11:00 UTC del día 10).
        $this->at('2027-07-10 11:00:00');
        $this->actingAs($reservation->user)->postJson("/api/reservations/{$reservation->code}/cancel")
            ->assertUnprocessable()->assertJsonPath('errors.reservation.0', 'Esta reserva ya no se puede cancelar.');

        // Cancelada a tiempo, un segundo intento falla y no genera otro reembolso.
        $this->at('2027-07-01 09:00:00');
        $this->actingAs($reservation->user)->postJson("/api/reservations/{$reservation->code}/cancel")->assertOk();
        $this->actingAs($reservation->user)->postJson("/api/reservations/{$reservation->code}/cancel")->assertUnprocessable();
        $this->assertSame(1, $reservation->payments()->where('type', PaymentType::Refund->value)->count());
    }

    public function test_las_estancias_en_curso_o_terminadas_no_se_cancelan(): void
    {
        $reservation = $this->paidReservation();
        $this->at('2027-07-01 09:00:00');

        foreach ([ReservationStatus::CheckedIn, ReservationStatus::Completed, ReservationStatus::NoShow] as $status) {
            $reservation->update(['status' => $status]);
            $this->actingAs($reservation->user)->postJson("/api/reservations/{$reservation->code}/cancel")->assertUnprocessable();
        }
    }
}
