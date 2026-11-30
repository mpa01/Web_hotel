<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Carga todos los datos de prueba en el orden correcto (cada seeder
 * depende de los anteriores: no hay habitaciones sin tipos, etc.).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            AmenitySeeder::class,
            RoomTypeSeeder::class,
            RoomSeeder::class,
            SeasonSeeder::class,
            DateBlockSeeder::class,
            DemoReservationSeeder::class,
        ]);
    }
}
