<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Amenity;
use App\Models\DateBlock;
use App\Models\Reservation;
use App\Models\RoomType;
use App\Models\Season;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Panel de administración: permisos, CRUDs, temporadas, bloqueos, estados y buzón.
 */
class AdminTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->makeUser(UserRole::Admin, 'admin@test.test');
    }

    /** Datos válidos de un tipo de habitación con sus 3 idiomas. */
    private function typePayload(array $override = []): array
    {
        $tr = fn ($l) => ['name' => "Nombre $l", 'short_description' => 'Corta', 'description' => 'Larga', 'bed_description' => 'Cama'];

        return array_merge([
            'slug' => 'suite-nueva', 'capacity' => 3, 'size_m2' => 30, 'base_price' => '150.00',
            'is_active' => true, 'sort_order' => 9, 'amenity_ids' => [],
            'translations' => ['es' => $tr('es'), 'en' => $tr('en'), 'de' => $tr('de')],
        ], $override);
    }

    public function test_solo_los_administradores_entran_en_el_panel(): void
    {
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
        $this->actingAs($this->makeUser())->getJson('/api/admin/dashboard')->assertForbidden();
        $this->actingAs($this->makeUser(email: 'otro@test.test'))->postJson('/api/admin/room-types', $this->typePayload())->assertForbidden();
        $this->actingAs($this->admin)->getJson('/api/admin/dashboard')->assertOk()->assertJsonStructure(['occupancy', 'arrivals', 'departures', 'pending']);
    }

    public function test_crud_de_tipos_con_textos_en_tres_idiomas_y_servicios(): void
    {
        $wifi = Amenity::create(['code' => 'wifi', 'icon' => 'wifi']);

        $id = $this->actingAs($this->admin)
            ->postJson('/api/admin/room-types', $this->typePayload(['amenity_ids' => [$wifi->id]]))
            ->assertCreated()
            ->assertJsonPath('translations.de.name', 'Nombre de')
            ->assertJsonPath('amenity_ids', [$wifi->id])
            ->json('id');

        // Falta un idioma y el slug tiene mayúsculas y espacios → errores de validación.
        $bad = $this->typePayload(['slug' => 'Mal Slug']);
        unset($bad['translations']['de']);
        $this->actingAs($this->admin)->postJson('/api/admin/room-types', $bad)
            ->assertUnprocessable()->assertJsonValidationErrors(['translations.de.name']);

        $this->actingAs($this->admin)->putJson("/api/admin/room-types/$id", $this->typePayload(['base_price' => '175.50', 'is_active' => false]))
            ->assertOk()->assertJson(['base_price' => '175.50', 'is_active' => false]);

        // Un tipo inactivo desaparece de la web pública.
        $this->getJson('/api/room-types/suite-nueva')->assertNotFound();

        $this->actingAs($this->admin)->deleteJson("/api/admin/room-types/$id")->assertNoContent();
        $this->assertDatabaseMissing('room_types', ['id' => $id]);
    }

    public function test_no_se_borra_un_tipo_con_habitaciones_ni_una_habitacion_con_reservas(): void
    {
        $type = $this->makeType();
        $room = $this->makeRoom($type, '101');
        $free = $this->makeRoom($type, '102');
        $this->makeReservation($this->makeUser(), $room, $this->day(5), $this->day(7));

        $this->actingAs($this->admin)->deleteJson("/api/admin/room-types/{$type->id}")
            ->assertUnprocessable()->assertJsonValidationErrors('room_type');
        $this->actingAs($this->admin)->deleteJson("/api/admin/rooms/{$room->id}")
            ->assertUnprocessable()->assertJsonValidationErrors('room');
        $this->actingAs($this->admin)->deleteJson("/api/admin/rooms/{$free->id}")->assertNoContent();

        // Número de habitación repetido.
        $this->actingAs($this->admin)->postJson('/api/admin/rooms', [
            'room_type_id' => $type->id, 'number' => '101', 'floor' => 1, 'is_active' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('number');
    }

    public function test_las_temporadas_no_se_pueden_solapar(): void
    {
        $type = $this->makeType();
        Season::create(['name' => 'Alta', 'start_date' => '2027-07-01', 'end_date' => '2027-07-31']);

        $this->actingAs($this->admin)->postJson('/api/admin/seasons', [
            'name' => 'Solapada', 'start_date' => '2027-07-31', 'end_date' => '2027-08-15', 'prices' => [],
        ])->assertUnprocessable()->assertJsonValidationErrors('start_date');

        // Justo al día siguiente sí se puede, con precio por tipo.
        $season = $this->actingAs($this->admin)->postJson('/api/admin/seasons', [
            'name' => 'Agosto', 'start_date' => '2027-08-01', 'end_date' => '2027-08-31', 'prices' => [$type->id => '199.00'],
        ])->assertCreated()->assertJsonPath("prices.{$type->id}", '199.00')->json();

        // Al editarse a sí misma no choca consigo misma; quitar el precio lo borra.
        $this->actingAs($this->admin)->putJson("/api/admin/seasons/{$season['id']}", [
            'name' => 'Agosto', 'start_date' => '2027-08-01', 'end_date' => '2027-08-30', 'prices' => [$type->id => null],
        ])->assertOk()->assertJsonPath('end_date', '2027-08-30');
        $this->assertDatabaseCount('season_prices', 0);
    }

    public function test_bloquear_fechas_con_reservas_pide_confirmacion(): void
    {
        $type = $this->makeType();
        $room = $this->makeRoom($type, '101');
        $other = $this->makeRoom($type, '102');
        $reservation = $this->makeReservation($this->makeUser(), $room, $this->day(10), $this->day(12));

        $payload = ['room_id' => $room->id, 'start_date' => $this->day(11), 'end_date' => $this->day(11), 'reason' => 'Pintura'];

        $this->actingAs($this->admin)->postJson('/api/admin/date-blocks', $payload)
            ->assertStatus(409)->assertJsonPath('affected.0.code', $reservation->code);
        $this->assertDatabaseCount('date_blocks', 0);

        // En otra habitación no afecta a nadie.
        $this->actingAs($this->admin)->postJson('/api/admin/date-blocks', [...$payload, 'room_id' => $other->id])->assertCreated();

        // Confirmando, se bloquea igualmente (la reserva sigue en pie).
        $this->actingAs($this->admin)->postJson('/api/admin/date-blocks', [...$payload, 'confirm' => true])
            ->assertCreated()->assertJsonPath('room_number', '101');
        $this->assertSame(ReservationStatus::Confirmed, $reservation->fresh()->status);

        // Bloqueo de todo el hotel → afecta a la reserva aunque no se diga la habitación.
        $this->actingAs($this->admin)->postJson('/api/admin/date-blocks', [...$payload, 'room_id' => null])->assertStatus(409);
    }

    public function test_cambios_de_estado_permitidos_y_prohibidos(): void
    {
        $room = $this->makeRoom($this->makeType(), '101');
        $reservation = $this->makeReservation($this->makeUser(), $room, $this->day(0), $this->day(2));
        $url = "/api/admin/reservations/{$reservation->code}/status";

        // confirmada → completada no se puede (antes hay que hacer el check-in).
        $this->actingAs($this->admin)->patchJson($url, ['status' => 'completed'])
            ->assertUnprocessable()->assertJsonPath('errors.status.0', 'Una reserva «confirmada» no puede pasar a «completada».');

        $this->actingAs($this->admin)->patchJson($url, ['status' => 'checked_in'])->assertOk()
            ->assertJson(['status' => 'checked_in', 'allowed_transitions' => ['completed']]);
        $this->actingAs($this->admin)->patchJson($url, ['status' => 'completed'])->assertOk()->assertJsonPath('allowed_transitions', []);
    }

    public function test_check_in_y_no_presentado_solo_desde_el_dia_de_llegada(): void
    {
        $room = $this->makeRoom($this->makeType(), '101');
        $future = $this->makeReservation($this->makeUser(), $room, $this->day(3), $this->day(5));

        // Antes del día de llegada no se ofrecen ni se aceptan.
        $this->actingAs($this->admin)->getJson("/api/admin/reservations/{$future->code}")
            ->assertJsonPath('allowed_transitions', ['cancelled']);
        foreach (['checked_in', 'no_show'] as $status) {
            $this->actingAs($this->admin)->patchJson("/api/admin/reservations/{$future->code}/status", ['status' => $status])
                ->assertUnprocessable()->assertJsonValidationErrors('status');
        }

        // El día de llegada, sí.
        $this->travelTo(now(config('hotel.timezone'))->addDays(3)->setTime(9, 0));
        $this->actingAs($this->admin)->patchJson("/api/admin/reservations/{$future->code}/status", ['status' => 'no_show'])
            ->assertOk()->assertJsonPath('status', 'no_show');
    }

    public function test_confirmar_a_mano_una_pendiente_caducada_comprueba_que_sigue_libre(): void
    {
        $room = $this->makeRoom($this->makeType(), '101');
        $pending = $this->makeReservation($this->makeUser(), $room, $this->day(5), $this->day(7), ReservationStatus::PendingPayment);
        $pending->update(['expires_at' => now()->subHour()]);

        // Mientras tanto, otra persona reservó esa habitación.
        $this->makeReservation($this->makeUser(email: 'otra@test.test'), $room, $this->day(6), $this->day(8));

        $this->actingAs($this->admin)->patchJson("/api/admin/reservations/{$pending->code}/status", ['status' => 'confirmed'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_el_admin_cancela_con_reembolso_de_la_politica_o_completo(): void
    {
        $room = $this->makeRoom($this->makeType(), '101');
        $user = $this->makeUser();

        // Llegada mañana: fuera del plazo gratuito.
        $a = $this->makeReservation($user, $room, $this->day(1), $this->day(3), total: '400.00');
        $b = $this->makeReservation($user, $this->makeRoom($this->makeType('otra'), '201'), $this->day(1), $this->day(3), total: '400.00');
        foreach ([$a, $b] as $r) {
            $r->payments()->create(['type' => PaymentType::Charge, 'status' => PaymentStatus::Succeeded, 'amount' => '400.00', 'reference' => 'SIM-'.$r->code]);
        }

        $this->actingAs($this->admin)->getJson("/api/admin/reservations/{$a->code}")
            ->assertOk()
            ->assertJsonPath('cancellation.policy.refund', '300.00')
            ->assertJsonPath('cancellation.full.refund', '400.00')
            ->assertJsonPath('user.email', 'cliente@test.test');

        $this->actingAs($this->admin)->patchJson("/api/admin/reservations/{$a->code}/status", ['status' => 'cancelled', 'refund' => 'policy'])
            ->assertOk()->assertJson(['status' => 'cancelled', 'penalty_amount' => '100.00', 'refunded_amount' => '300.00']);

        $this->actingAs($this->admin)->patchJson("/api/admin/reservations/{$b->code}/status", ['status' => 'cancelled', 'refund' => 'full'])
            ->assertOk()->assertJson(['penalty_amount' => '0.00', 'refunded_amount' => '400.00']);

        // Hay que decir qué reembolso aplicar.
        $c = $this->makeReservation($user, $this->makeRoom($this->makeType('tercera'), '301'), $this->day(1), $this->day(3));
        $this->actingAs($this->admin)->patchJson("/api/admin/reservations/{$c->code}/status", ['status' => 'cancelled'])
            ->assertUnprocessable()->assertJsonValidationErrors('refund');
    }

    public function test_listado_de_reservas_con_busqueda_y_filtros(): void
    {
        $room = $this->makeRoom($this->makeType(), '101');
        $ana = $this->makeUser(email: 'ana@test.test');
        $ana->update(['name' => 'Ana Pérez']);
        $r1 = $this->makeReservation($ana, $room, $this->day(5), $this->day(7));
        $this->makeReservation($this->makeUser(email: 'luis@test.test'), $room, $this->day(10), $this->day(12), ReservationStatus::Cancelled);

        $this->actingAs($this->admin)->getJson('/api/admin/reservations?q=Pérez')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', $r1->code);
        $this->actingAs($this->admin)->getJson('/api/admin/reservations?status=cancelled')->assertJsonCount(1, 'data');
        // Un intento de inyección se trata como texto normal.
        $this->actingAs($this->admin)->getJson("/api/admin/reservations?q=' OR 1=1 --")->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_calendario_con_reservas_y_bloqueos(): void
    {
        $type = $this->makeType();
        $room = $this->makeRoom($type, '101');
        $r = $this->makeReservation($this->makeUser(), $room, $this->day(2), $this->day(4));
        $this->makeReservation($this->makeUser(email: 'c@test.test'), $room, $this->day(5), $this->day(6), ReservationStatus::Cancelled);
        DateBlock::create(['room_id' => null, 'start_date' => $this->day(8), 'end_date' => $this->day(8), 'reason' => 'Evento']);

        $this->actingAs($this->admin)->getJson("/api/admin/calendar?from={$this->day(0)}&days=14")
            ->assertOk()
            ->assertJsonCount(1, 'rooms')
            ->assertJsonCount(1, 'stays')               // la cancelada no sale
            ->assertJsonPath('stays.0.code', $r->code)
            ->assertJsonPath('blocks.0.room_id', null);

        $this->actingAs($this->admin)->getJson('/api/admin/calendar?days=100')->assertUnprocessable();
    }

    public function test_subida_de_fotos_validada_y_portada(): void
    {
        Storage::fake('public');
        $type = $this->makeType();

        $this->actingAs($this->admin)->post("/api/admin/room-types/{$type->id}/images", [
            'image' => UploadedFile::fake()->create('virus.svg', 10, 'image/svg+xml'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('image');

        $this->actingAs($this->admin)->post("/api/admin/room-types/{$type->id}/images", [
            'image' => UploadedFile::fake()->image('pequeña.jpg', 300, 200),
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        $first = $this->actingAs($this->admin)->post("/api/admin/room-types/{$type->id}/images", [
            'image' => UploadedFile::fake()->image('playa.jpg', 1200, 800),
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('is_cover', true)->json();

        $this->assertStringStartsWith('/storage/room-types/', $first['url']);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $first['url']));

        $second = $this->actingAs($this->admin)->post("/api/admin/room-types/{$type->id}/images", [
            'image' => UploadedFile::fake()->image('terraza.png', 1200, 800),
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('is_cover', false)->json();

        $this->actingAs($this->admin)->postJson("/api/admin/room-type-images/{$second['id']}/cover")->assertNoContent();
        $this->assertTrue(RoomType::find($type->id)->images()->find($second['id'])->is_cover);

        // Al borrar la portada, la otra pasa a serlo y el archivo desaparece.
        $this->actingAs($this->admin)->deleteJson("/api/admin/room-type-images/{$second['id']}")->assertNoContent();
        Storage::disk('public')->assertMissing(str_replace('/storage/', '', $second['url']));
        $this->assertTrue(RoomType::find($type->id)->images()->find($first['id'])->is_cover);
    }

    public function test_buzon_de_pruebas(): void
    {
        $this->postJson('/api/forgot-password', ['email' => 'admin@test.test'])->assertOk();

        $id = $this->actingAs($this->admin)->getJson('/api/admin/emails')->assertOk()
            ->assertJsonPath('data.0.to', 'admin@test.test')->json('data.0.id');

        $this->actingAs($this->admin)->getJson("/api/admin/emails/$id")->assertOk()
            ->assertJsonPath('subject', 'Restablecer tu contraseña de AI Hotels');
    }
}
