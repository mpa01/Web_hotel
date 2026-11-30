<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Seeder;

/**
 * Las 40 habitaciones físicas: 4 plantas de 10 habitaciones.
 *
 *  Planta 1 (101-110): Doble Brisa ×8, Familiar Palmeras ×2 (junto al jardín)
 *  Planta 2 (201-210): Doble Brisa ×4, Doble Vista Mar ×4, Familiar Palmeras ×2
 *  Planta 3 (301-310): Doble Vista Mar ×8, Junior Suite Terraza ×2
 *  Planta 4 (401-410): Junior Suite Terraza ×6, Suite Atardecer ×4
 *
 *  Total: Doble Brisa 12 · Doble Vista Mar 12 · Junior Suite 8 · Suite Atardecer 4 · Familiar 4
 */
class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $layout = [
            1 => ['doble-brisa' => 8, 'familiar-palmeras' => 2],
            2 => ['doble-brisa' => 4, 'doble-vista-mar' => 4, 'familiar-palmeras' => 2],
            3 => ['doble-vista-mar' => 8, 'junior-suite-terraza' => 2],
            4 => ['junior-suite-terraza' => 6, 'suite-atardecer' => 4],
        ];

        // Detalles que ayudan al cliente a elegir una habitación concreta.
        $notes = [
            '101' => 'Junto a la recepción, ideal si prefieres no usar ascensor',
            '108' => 'Ventana al jardín de palmeras',
            '110' => 'Acceso directo a la piscina',
            '208' => 'Esquina, con más luz',
            '210' => 'Habitaciones comunicadas disponibles con la 209',
            '301' => 'Más alejada del ascensor, muy tranquila',
            '308' => 'Esquina, balcón más amplio',
            '406' => 'Terraza con vistas al paseo marítimo',
            '410' => 'Esquina, la terraza más grande del hotel',
        ];

        $typeIds = RoomType::query()->pluck('id', 'slug');

        foreach ($layout as $floor => $groups) {
            $number = $floor * 100 + 1;

            foreach ($groups as $slug => $count) {
                for ($i = 0; $i < $count; $i++, $number++) {
                    Room::create([
                        'room_type_id' => $typeIds[$slug],
                        'number' => (string) $number,
                        'floor' => $floor,
                        'notes' => $notes[(string) $number] ?? null,
                        'is_active' => true,
                    ]);
                }
            }
        }
    }
}
