<?php

namespace Database\Seeders;

use App\Models\RoomType;
use App\Models\Season;
use Illuminate\Database\Seeder;

/**
 * Temporadas del año actual y el siguiente, para que los datos de prueba
 * sigan siendo útiles se ejecuten cuando se ejecuten.
 *
 * Las fechas que no caen en ninguna temporada (primavera y otoño temprano)
 * usan el precio base de cada tipo de habitación.
 */
class SeasonSeeder extends Seeder
{
    public function run(): void
    {
        $types = RoomType::all();
        $year = (int) now()->year;

        foreach ([$year, $year + 1] as $y) {
            // [nombre, inicio, fin (incluido), multiplicador sobre el precio base]
            $seasons = [
                ["Temporada baja invierno {$y}", "{$y}-01-07", "{$y}-03-31", 0.80],
                ["Temporada alta verano {$y}", "{$y}-06-15", "{$y}-09-15", 1.35],
                ["Temporada baja otoño {$y}", "{$y}-11-01", "{$y}-12-20", 0.80],
                ['Navidad '.$y.'/'.($y + 1), "{$y}-12-21", ($y + 1).'-01-06', 1.20],
            ];

            foreach ($seasons as [$name, $start, $end, $multiplier]) {
                $season = Season::create(['name' => $name, 'start_date' => $start, 'end_date' => $end]);

                foreach ($types as $type) {
                    $season->prices()->create([
                        'room_type_id' => $type->id,
                        // Redondeado a euros enteros, como en una tarifa real.
                        'price_per_night' => round(((float) $type->base_price) * $multiplier),
                    ]);
                }
            }
        }
    }
}
