<?php

namespace Tests;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\PricingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Base de todos los tests: base de datos SQLite en memoria vacía en cada test
 * y ayudas para crear un hotel pequeño, usuarios y reservas.
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Las peticiones de prueba de Symfony llevan «Accept-Language: en-us» por
        // defecto. Como en la web real, se envía el idioma: español salvo que el test diga otro.
        $this->withHeader('Accept-Language', 'es');
    }

    /** Cabeceras que envía la web React: Sanctum la trata como SPA (cookies de sesión). */
    protected function spaHeaders(): array
    {
        return ['Origin' => 'http://localhost:5173', 'Referer' => 'http://localhost:5173/', 'Accept' => 'application/json'];
    }

    protected function makeType(string $slug = 'doble', int $capacity = 2, string $basePrice = '100.00'): RoomType
    {
        $type = RoomType::create([
            'slug' => $slug, 'capacity' => $capacity, 'size_m2' => 20,
            'base_price' => $basePrice, 'is_active' => true, 'sort_order' => 0,
        ]);

        foreach (['es', 'en', 'de'] as $locale) {
            $type->translations()->create([
                'locale' => $locale,
                'name' => "$slug ($locale)",
                'short_description' => 'Corta',
                'description' => 'Larga',
                'bed_description' => 'Cama',
            ]);
        }

        return $type;
    }

    protected function makeRoom(RoomType $type, string $number): Room
    {
        return Room::create(['room_type_id' => $type->id, 'number' => $number, 'floor' => (int) $number[0], 'is_active' => true]);
    }

    protected function makeUser(UserRole $role = UserRole::Customer, string $email = 'cliente@test.test'): User
    {
        $user = new User(['name' => 'Prueba', 'email' => $email, 'password' => 'Secreto123', 'locale' => 'es']);
        $user->role = $role;
        $user->save();

        return $user;
    }

    /** Crea una reserva directamente en la base de datos (sin pasar por la API). */
    protected function makeReservation(
        User $user,
        Room $room,
        string $checkIn,
        string $checkOut,
        ReservationStatus $status = ReservationStatus::Confirmed,
        string $total = '400.00',
    ): Reservation {
        $reservation = Reservation::create([
            'code' => Reservation::generateCode(),
            'user_id' => $user->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guests' => 2,
            'status' => $status,
            'total_amount' => $total,
            'locale' => 'es',
            'expires_at' => $status === ReservationStatus::PendingPayment ? now()->addMinutes(15) : null,
            'confirmed_at' => $status === ReservationStatus::Confirmed ? now() : null,
        ]);

        $reservation->rooms()->create([
            'room_id' => $room->id,
            'room_type_id' => $room->room_type_id,
            'guests' => 2,
            'price_total' => $total,
            'nightly_prices' => [],
        ]);

        return $reservation;
    }

    /** Fecha relativa a hoy (hora de Madrid) en formato AAAA-MM-DD. */
    protected function day(int $offset): string
    {
        return CarbonImmutable::now(config('hotel.timezone'))->startOfDay()->addDays($offset)->toDateString();
    }

    protected function cents(string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    protected function money(int $cents): string
    {
        return PricingService::fromCents($cents);
    }
}
