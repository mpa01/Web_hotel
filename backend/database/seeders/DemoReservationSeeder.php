<?php

namespace Database\Seeders;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\DateBlock;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\PricingService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Reservas de ejemplo, relativas a la fecha de hoy:
 *
 *  - Para cliente@aihotels.test, una de cada caso que hay que poder probar:
 *    estancia pasada, reserva de 2 habitaciones, reserva dentro de las
 *    72 h (cancelarla cuesta un 25 %) y una reserva ya cancelada.
 *  - Ocupación repartida para el resto de clientes, para el calendario del admin.
 *
 * Usa una semilla fija, así cada instalación genera la misma ocupación
 * (solo cambian los códigos de reserva, que son aleatorios de verdad).
 */
class DemoReservationSeeder extends Seeder
{
    private PricingService $pricing;

    public function run(): void
    {
        $this->pricing = app(PricingService::class);
        mt_srand(2026);

        $today = CarbonImmutable::today();
        $client = User::query()->where('email', 'cliente@aihotels.test')->firstOrFail();

        $this->book($client, [['doble-vista-mar', 2]], $today->subDays(40), $today->subDays(36));
        $this->book($client, [['doble-brisa', 2], ['doble-brisa', 2]], $today->addDays(20), $today->addDays(25));
        $this->book($client, [['suite-atardecer', 2]], $today->addDays(2), $today->addDays(5));
        $this->book($client, [['junior-suite-terraza', 2]], $today->addDays(45), $today->addDays(48), cancelled: true);

        // Ocupación aleatoria (pero repetible) entre hace 20 días y dentro de 75.
        $others = User::query()
            ->where('role', UserRole::Customer->value)
            ->whereKeyNot($client->id)
            ->get();

        // Más peso a las dobles: el hotel está pensado para parejas.
        $weighted = ['doble-brisa', 'doble-brisa', 'doble-vista-mar', 'doble-vista-mar',
            'junior-suite-terraza', 'suite-atardecer', 'familiar-palmeras'];

        for ($i = 0; $i < 60; $i++) {
            $slug = $weighted[mt_rand(0, count($weighted) - 1)];
            $checkIn = $today->addDays(mt_rand(-20, 75));
            $checkOut = $checkIn->addDays(mt_rand(2, 7));
            $guests = $slug === 'familiar-palmeras' ? mt_rand(3, 4) : 2;
            $user = $others[mt_rand(0, $others->count() - 1)];

            $this->book($user, [[$slug, $guests]], $checkIn, $checkOut, cancelled: mt_rand(1, 10) === 1);
        }
    }

    /**
     * Crea una reserva con sus habitaciones y pagos. Si algún tipo no tiene
     * habitación libre en esas fechas, la reserva se descarta sin error.
     *
     * @param  array<int, array{0: string, 1: int}>  $requested  [[slug, huéspedes], …]
     */
    private function book(User $user, array $requested, CarbonImmutable $checkIn, CarbonImmutable $checkOut, bool $cancelled = false): void
    {
        $in = $checkIn->toDateString();
        $out = $checkOut->toDateString();
        $lines = [];
        $usedRoomIds = [];
        $totalCents = 0;

        foreach ($requested as [$slug, $guests]) {
            $type = RoomType::query()->where('slug', $slug)->firstOrFail();
            $room = $type->rooms()
                ->whereNotIn('id', $usedRoomIds)
                ->orderBy('number')
                ->get()
                ->first(fn (Room $r) => $this->isFree($r, $in, $out));

            if (! $room) {
                return;
            }

            $quote = $this->pricing->quote($type, $checkIn, $checkOut);
            $usedRoomIds[] = $room->id;
            $totalCents += (int) round(((float) $quote['total']) * 100);
            $lines[] = [
                'room_id' => $room->id,
                'room_type_id' => $type->id,
                'guests' => $guests,
                'price_total' => $quote['total'],
                'nightly_prices' => $quote['nights'],
            ];
        }

        $today = CarbonImmutable::today();
        $status = match (true) {
            $cancelled => ReservationStatus::Cancelled,
            $checkOut->lte($today) => ReservationStatus::Completed,
            $checkIn->lte($today) => ReservationStatus::CheckedIn,
            default => ReservationStatus::Confirmed,
        };

        $total = PricingService::fromCents($totalCents);
        $createdAt = $checkIn->subDays(mt_rand(15, 60))->setTime(mt_rand(9, 22), mt_rand(0, 59));

        // En las estancias lejanas, la fecha calculada caería en el futuro:
        // en ese caso la reserva se hizo «hace unos días».
        $now = CarbonImmutable::now();
        if ($createdAt->gt($now)) {
            $createdAt = $now->subDays(mt_rand(1, 14))->setTime(mt_rand(9, 22), mt_rand(0, 59));
        }

        $reservation = new Reservation([
            'code' => Reservation::generateCode(),
            'user_id' => $user->id,
            'check_in' => $in,
            'check_out' => $out,
            'guests' => array_sum(array_column($requested, 1)),
            'status' => $status,
            'total_amount' => $total,
            'locale' => $user->locale,
            'confirmed_at' => $createdAt,
            // Las canceladas de ejemplo se cancelaron con tiempo: reembolso completo.
            // Nunca en el futuro: como mucho, ahora mismo.
            'cancelled_at' => $cancelled ? $createdAt->addDays(3)->min($now) : null,
            'refunded_amount' => $cancelled ? $total : 0,
        ]);
        $reservation->created_at = $createdAt;
        $reservation->save();

        foreach ($lines as $line) {
            $reservation->rooms()->create($line);
        }

        // El cobro lleva la fecha de la reserva y el reembolso, la de la cancelación.
        $this->savePayment($reservation, PaymentType::Charge, $total, $createdAt);

        if ($cancelled) {
            $this->savePayment($reservation, PaymentType::Refund, $total, $reservation->cancelled_at);
        }
    }

    private function savePayment(Reservation $reservation, PaymentType $type, string $amount, $at): void
    {
        $payment = $reservation->payments()->make($this->payment($type, $amount));
        $payment->created_at = $payment->updated_at = $at;
        $payment->save();
    }

    /**
     * Una habitación está libre si ninguna reserva vigente la ocupa esas
     * noches y no hay un bloqueo de esa habitación o de todo el hotel.
     */
    private function isFree(Room $room, string $checkIn, string $checkOut): bool
    {
        $taken = ReservationRoom::query()
            ->where('room_id', $room->id)
            ->whereHas('reservation', fn ($q) => $q
                ->whereNotIn('status', [ReservationStatus::Cancelled->value, ReservationStatus::NoShow->value])
                ->overlapping($checkIn, $checkOut))
            ->exists();

        $blocked = DateBlock::query()
            ->overlappingStay($checkIn, $checkOut)
            ->where(fn ($q) => $q->whereNull('room_id')->orWhere('room_id', $room->id))
            ->exists();

        return ! $taken && ! $blocked;
    }

    /** Movimiento de la pasarela simulada con la tarjeta de prueba 4242. */
    private function payment(PaymentType $type, string $amount): array
    {
        return [
            'type' => $type,
            'status' => PaymentStatus::Succeeded,
            'amount' => $amount,
            'card_brand' => 'Visa',
            'card_last4' => '4242',
            'reference' => 'SIM-'.Str::upper(Str::random(16)),
        ];
    }
}
