<?php

namespace Database\Seeders;

use App\Models\DateBlock;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Un bloqueo de ejemplo: la habitación 205 en mantenimiento dentro de unos días.
 */
class DateBlockSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@aihotels.test')->firstOrFail();
        $room = Room::query()->where('number', '205')->firstOrFail();

        DateBlock::create([
            'room_id' => $room->id,
            'start_date' => today()->addDays(10)->toDateString(),
            'end_date' => today()->addDays(14)->toDateString(),
            'reason' => 'Mantenimiento: pintura y revisión del aire acondicionado',
            'created_by' => $admin->id,
        ]);
    }
}
