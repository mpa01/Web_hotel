<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Reservation;
use Tests\TestCase;

/**
 * Creación de reservas y acceso a «Mis reservas».
 */
class ReservationTest extends TestCase
{
    public function test_crea_una_reserva_de_varias_habitaciones_pendiente_de_pago(): void
    {
        $doble = $this->makeType('doble', 2, '100.00');
        $familiar = $this->makeType('familiar', 4, '180.00');
        $r1 = $this->makeRoom($doble, '101');
        $r2 = $this->makeRoom($familiar, '201');
        $user = $this->makeUser();

        // Congela el reloj en un segundo exacto para comparar expires_at sin decimales.
        $this->freezeSecond();

        $response = $this->actingAs($user)->postJson('/api/reservations', [
            'check_in' => $this->day(5),
            'check_out' => $this->day(8),
            'rooms' => [['room_id' => $r1->id, 'guests' => 2], ['room_id' => $r2->id, 'guests' => 3]],
            'special_requests' => '<script>alert(1)</script> Cuna, por favor',
        ], ['Accept-Language' => 'en']);

        $response->assertCreated()
            ->assertJsonPath('status', 'pending_payment')
            ->assertJsonPath('guests', 5)
            ->assertJsonPath('nights', 3)
            ->assertJsonPath('total_amount', '840.00')      // 3 × 100 + 3 × 180
            ->assertJsonPath('penalty_amount', '0.00')
            ->assertJsonPath('refunded_amount', '0.00')
            ->assertJsonCount(2, 'rooms');

        $reservation = Reservation::sole();
        $this->assertMatchesRegularExpression('/^AIH-[A-Z0-9]{6}$/', $reservation->code);
        $this->assertSame('en', $reservation->locale);    // emails en el idioma del cliente
        $this->assertTrue($reservation->expires_at->equalTo(now()->addMinutes(15)));
        // El texto se guarda tal cual: React lo mostrará escapado, nunca como HTML.
        $this->assertSame('<script>alert(1)</script> Cuna, por favor', $reservation->special_requests);
    }

    public function test_no_se_puede_reservar_una_habitacion_ya_ocupada(): void
    {
        $type = $this->makeType();
        $room = $this->makeRoom($type, '101');
        $this->makeReservation($this->makeUser(email: 'otro@test.test'), $room, $this->day(5), $this->day(8));

        $this->actingAs($this->makeUser())->postJson('/api/reservations', [
            'check_in' => $this->day(7),
            'check_out' => $this->day(9),
            'rooms' => [['room_id' => $room->id, 'guests' => 2]],
        ])->assertUnprocessable()
            ->assertJsonPath('errors', ['rooms.0.room_id' => ['La habitación 101 ya no está disponible en esas fechas. Elige otra.']]);

        $this->assertSame(1, Reservation::count());
    }

    public function test_una_pendiente_retiene_la_habitacion_hasta_que_caduca(): void
    {
        $room = $this->makeRoom($this->makeType(), '101');
        $payload = ['check_in' => $this->day(5), 'check_out' => $this->day(6), 'rooms' => [['room_id' => $room->id, 'guests' => 1]]];

        $this->actingAs($this->makeUser())->postJson('/api/reservations', $payload)->assertCreated();

        // Otro cliente lo intenta a los 10 minutos: sigue retenida.
        $other = $this->makeUser(email: 'otro@test.test');
        $this->travel(10)->minutes();
        $this->actingAs($other)->postJson('/api/reservations', $payload)->assertUnprocessable();

        // A los 16 minutos la retención ha caducado y ya puede reservarla.
        $this->travel(6)->minutes();
        $this->actingAs($other)->postJson('/api/reservations', $payload)->assertCreated();
    }

    public function test_no_caben_mas_huespedes_que_la_capacidad(): void
    {
        $room = $this->makeRoom($this->makeType('doble', 2), '101');

        $this->actingAs($this->makeUser())->postJson('/api/reservations', [
            'check_in' => $this->day(5), 'check_out' => $this->day(6),
            'rooms' => [['room_id' => $room->id, 'guests' => 3]],
        ])->assertUnprocessable()->assertJsonValidationErrors('rooms.0.guests');
    }

    public function test_validacion_de_la_peticion_de_reserva(): void
    {
        $room = $this->makeRoom($this->makeType(), '101');
        $user = $this->makeUser();

        // Sin habitaciones, la misma habitación dos veces, o una que no existe.
        $this->actingAs($user)->postJson('/api/reservations', ['check_in' => $this->day(5), 'check_out' => $this->day(6), 'rooms' => []])
            ->assertUnprocessable()->assertJsonValidationErrors('rooms');
        $this->actingAs($user)->postJson('/api/reservations', [
            'check_in' => $this->day(5), 'check_out' => $this->day(6),
            'rooms' => [['room_id' => $room->id, 'guests' => 1], ['room_id' => $room->id, 'guests' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('rooms.1.room_id');
        $this->actingAs($user)->postJson('/api/reservations', [
            'check_in' => $this->day(5), 'check_out' => $this->day(6),
            'rooms' => [['room_id' => 9999, 'guests' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('rooms.0.room_id');

        // Más habitaciones del máximo permitido.
        $tooMany = array_fill(0, config('hotel.max_rooms_per_reservation') + 1, ['room_id' => $room->id, 'guests' => 1]);
        $this->actingAs($user)->postJson('/api/reservations', ['check_in' => $this->day(5), 'check_out' => $this->day(6), 'rooms' => $tooMany])
            ->assertUnprocessable()->assertJsonValidationErrors('rooms');
    }

    public function test_hay_que_estar_registrado_para_reservar(): void
    {
        $room = $this->makeRoom($this->makeType(), '101');

        $this->postJson('/api/reservations', [
            'check_in' => $this->day(5), 'check_out' => $this->day(6),
            'rooms' => [['room_id' => $room->id, 'guests' => 1]],
        ])->assertUnauthorized();
    }

    public function test_un_cliente_solo_ve_sus_reservas(): void
    {
        $room = $this->makeRoom($this->makeType(), '101');
        $ana = $this->makeUser(email: 'ana@test.test');
        $luis = $this->makeUser(email: 'luis@test.test');
        $deAna = $this->makeReservation($ana, $room, $this->day(5), $this->day(6));
        $this->makeReservation($luis, $room, $this->day(10), $this->day(12));

        $this->actingAs($ana)->getJson('/api/reservations')->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.code', $deAna->code);

        // Luis no puede ver, consultar ni cancelar la reserva de Ana: 404, como si no existiera.
        $this->actingAs($luis)->getJson("/api/reservations/{$deAna->code}")->assertNotFound();
        $this->actingAs($luis)->getJson("/api/reservations/{$deAna->code}/cancellation-quote")->assertNotFound();
        $this->actingAs($luis)->postJson("/api/reservations/{$deAna->code}/cancel")->assertNotFound();
        $this->assertSame(ReservationStatus::Confirmed, $deAna->fresh()->status);

        // Un administrador sí puede verla.
        $admin = $this->makeUser(UserRole::Admin, 'admin@test.test');
        $this->actingAs($admin)->getJson("/api/reservations/{$deAna->code}")->assertOk()
            ->assertJsonPath('user.email', 'ana@test.test');
    }
}
