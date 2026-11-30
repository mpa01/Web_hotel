<?php

namespace App\Services;

use App\Models\RoomType;
use App\Models\Season;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Calcula el precio de una estancia noche a noche.
 *
 * Cada noche usa el precio de la temporada que la contiene; si no hay
 * temporada, el precio base del tipo de habitación. Los cálculos se hacen
 * en céntimos (enteros) para evitar errores de redondeo con decimales.
 */
class PricingService
{
    /**
     * @return array{total: string, nights: array<int, array{date: string, price: string, season: string|null}>}
     */
    public function quote(RoomType $type, CarbonInterface $checkIn, CarbonInterface $checkOut): array
    {
        $from = CarbonImmutable::parse($checkIn->toDateString());
        $to = CarbonImmutable::parse($checkOut->toDateString());

        // Temporadas que tocan alguna noche de la estancia (la última noche es checkOut - 1).
        $seasons = Season::query()
            ->touching($from->toDateString(), $to->subDay()->toDateString())
            ->with(['prices' => fn ($q) => $q->where('room_type_id', $type->id)])
            ->get();

        $nights = [];
        $totalCents = 0;

        for ($night = $from; $night->lt($to); $night = $night->addDay()) {
            $season = $seasons->first(
                fn (Season $s) => $night->betweenIncluded($s->start_date, $s->end_date)
            );

            $price = $season?->prices->first()?->price_per_night ?? $type->base_price;
            $cents = (int) round(((float) $price) * 100);
            $totalCents += $cents;

            $nights[] = [
                'date' => $night->toDateString(),
                'price' => self::fromCents($cents),
                'season' => $season?->name,
            ];
        }

        return ['total' => self::fromCents($totalCents), 'nights' => $nights];
    }

    /** 12345 → «123.45» (formato que espera una columna DECIMAL). */
    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
