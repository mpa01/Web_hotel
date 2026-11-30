<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Models\DateBlock;
use App\Models\Season;
use Tests\TestCase;

/**
 * Disponibilidad: solapes, bloqueos, retenciones caducadas y precios por temporada.
 */
class AvailabilityTest extends TestCase
{
    /** Números de las habitaciones libres de un tipo para esas fechas. */
    private function freeNumbers(string $slug, string $in, string $out): array
    {
        return collect($this->getJson("/api/availability/$slug/rooms?check_in=$in&check_out=$out")
            ->assertOk()->json('rooms'))->pluck('number')->all();
    }

    public function test_una_reserva_ocupa_sus_noches_pero_no_el_dia_de_salida(): void
    {
        $type = $this->makeType();
        $room = $this->makeRoom($type, '101');
        $this->makeRoom($type, '102');
        $this->makeReservation($this->makeUser(), $room, $this->day(10), $this->day(13));

        // Se solapa (empieza a mitad de la estancia) → la 101 no sale.
        $this->assertSame(['102'], $this->freeNumbers('doble', $this->day(12), $this->day(15)));
        // Envuelve la estancia entera → tampoco.
        $this->assertSame(['102'], $this->freeNumbers('doble', $this->day(9), $this->day(14)));
        // Llega el mismo día que sale la otra reserva → sí está libre.
        $this->assertSame(['101', '102'], $this->freeNumbers('doble', $this->day(13), $this->day(15)));
        // Sale el mismo día que llega la otra → sí está libre.
        $this->assertSame(['101', '102'], $this->freeNumbers('doble', $this->day(8), $this->day(10)));
    }

    public function test_las_canceladas_y_las_pendientes_caducadas_no_ocupan(): void
    {
        $type = $this->makeType();
        $user = $this->makeUser();
        $cancelled = $this->makeRoom($type, '101');
        $expired = $this->makeRoom($type, '102');
        $holding = $this->makeRoom($type, '103');

        $this->makeReservation($user, $cancelled, $this->day(5), $this->day(8), ReservationStatus::Cancelled);
        $this->makeReservation($user, $expired, $this->day(5), $this->day(8), ReservationStatus::PendingPayment)
            ->update(['expires_at' => now()->subMinute()]);
        $this->makeReservation($user, $holding, $this->day(5), $this->day(8), ReservationStatus::PendingPayment);

        $this->assertSame(['101', '102'], $this->freeNumbers('doble', $this->day(5), $this->day(8)));
    }

    public function test_bloqueos_de_habitacion_y_de_todo_el_hotel(): void
    {
        $type = $this->makeType();
        $room = $this->makeRoom($type, '101');
        $this->makeRoom($type, '102');

        // Bloqueo de la 101 las noches day(10) y day(11) (ambas incluidas).
        DateBlock::create(['room_id' => $room->id, 'start_date' => $this->day(10), 'end_date' => $this->day(11), 'reason' => 'Pintura']);

        $this->assertSame(['102'], $this->freeNumbers('doble', $this->day(11), $this->day(12)));
        $this->assertSame(['102'], $this->freeNumbers('doble', $this->day(8), $this->day(11)));
        // Llegar el día siguiente al último bloqueado o salir el primero bloqueado está permitido.
        $this->assertSame(['101', '102'], $this->freeNumbers('doble', $this->day(12), $this->day(14)));
        $this->assertSame(['101', '102'], $this->freeNumbers('doble', $this->day(8), $this->day(10)));

        // Bloqueo de todo el hotel → nada libre.
        DateBlock::create(['room_id' => null, 'start_date' => $this->day(20), 'end_date' => $this->day(20), 'reason' => 'Evento']);
        $this->assertSame([], $this->freeNumbers('doble', $this->day(19), $this->day(22)));
        $this->getJson("/api/availability?check_in={$this->day(19)}&check_out={$this->day(22)}&guests=2")
            ->assertOk()->assertJson(['hotel_closed' => true, 'room_types' => []]);
    }

    public function test_las_habitaciones_inactivas_no_salen(): void
    {
        $type = $this->makeType();
        $this->makeRoom($type, '101')->update(['is_active' => false]);
        $this->makeRoom($type, '102');

        $this->assertSame(['102'], $this->freeNumbers('doble', $this->day(1), $this->day(2)));
    }

    public function test_busqueda_filtra_por_capacidad_con_una_habitacion(): void
    {
        $this->makeRoom($this->makeType('doble', 2), '101');
        $this->makeRoom($this->makeType('familiar', 4), '102');

        $slugs = fn (string $q) => collect($this->getJson("/api/availability?$q")->assertOk()->json('room_types'))->pluck('slug')->all();
        $stay = "check_in={$this->day(3)}&check_out={$this->day(5)}";

        $this->assertSame(['doble', 'familiar'], $slugs("$stay&guests=2"));
        $this->assertSame(['familiar'], $slugs("$stay&guests=3"));
        // Con varias habitaciones salen todos los tipos: el cliente reparte a los huéspedes.
        $this->assertSame(['doble', 'familiar'], $slugs("$stay&guests=5&rooms=2"));
    }

    public function test_el_precio_cambia_de_temporada_a_mitad_de_estancia(): void
    {
        $type = $this->makeType('doble', 2, '100.00');
        $this->makeRoom($type, '101');

        // Temporada alta solo las noches day(11) y day(12).
        $season = Season::create(['name' => 'Alta', 'start_date' => $this->day(11), 'end_date' => $this->day(12)]);
        $season->prices()->create(['room_type_id' => $type->id, 'price_per_night' => '150.00']);

        // Noches: day(10)=100, day(11)=150, day(12)=150, day(13)=100 → 500.
        $result = $this->getJson("/api/availability?check_in={$this->day(10)}&check_out={$this->day(14)}&guests=2")
            ->assertOk()->json('room_types.0');

        $this->assertSame('500.00', $result['price_total']);
        $this->assertSame(['100.00', '150.00', '150.00', '100.00'], array_column($result['nightly'], 'price'));
        $this->assertSame([null, 'Alta', 'Alta', null], array_column($result['nightly'], 'season'));
    }

    public function test_validacion_de_fechas_y_huespedes(): void
    {
        $this->makeRoom($this->makeType(), '101');

        // Llegada en el pasado y salida anterior a la llegada.
        $this->getJson("/api/availability?check_in={$this->day(-1)}&check_out={$this->day(-2)}&guests=2")
            ->assertUnprocessable()->assertJsonValidationErrors(['check_in', 'check_out']);

        // Más de 30 noches.
        $this->getJson("/api/availability?check_in={$this->day(1)}&check_out={$this->day(32)}&guests=2")
            ->assertUnprocessable()->assertJsonValidationErrors('check_out');

        // Más allá de un año vista.
        $this->getJson("/api/availability?check_in={$this->day(400)}&check_out={$this->day(402)}&guests=2")
            ->assertUnprocessable()->assertJsonValidationErrors('check_in');

        // Menos huéspedes que habitaciones, o más de los que caben.
        $this->getJson("/api/availability?check_in={$this->day(1)}&check_out={$this->day(2)}&guests=1&rooms=2")
            ->assertUnprocessable()->assertJsonValidationErrors('guests');
        $this->getJson("/api/availability?check_in={$this->day(1)}&check_out={$this->day(2)}&guests=5&rooms=2")
            ->assertUnprocessable()->assertJsonValidationErrors('guests');

        // Formato de fecha incorrecto (protección también frente a inyección).
        $this->getJson("/api/availability?check_in=2027-01-01'%20OR%201=1&check_out={$this->day(2)}&guests=2")
            ->assertUnprocessable()->assertJsonValidationErrors('check_in');
    }

    public function test_catalogo_traducido_y_precio_desde(): void
    {
        $type = $this->makeType('doble', 2, '100.00');
        $season = Season::create(['name' => 'Baja', 'start_date' => $this->day(30), 'end_date' => $this->day(60)]);
        $season->prices()->create(['room_type_id' => $type->id, 'price_per_night' => '80.00']);

        $this->getJson('/api/room-types', ['Accept-Language' => 'de'])
            ->assertOk()
            ->assertHeader('Content-Language', 'de')
            ->assertJsonPath('0.name', 'doble (de)')
            ->assertJsonPath('0.from_price', '80.00');

        $this->getJson('/api/room-types/doble?lang=en')->assertOk()->assertJsonPath('name', 'doble (en)');
        $this->getJson('/api/room-types/no-existe')->assertNotFound();
    }
}
