<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una habitación dentro de una reserva, con su precio desglosado por noche.
 */
class ReservationRoom extends Model
{
    protected $fillable = ['room_id', 'room_type_id', 'guests', 'price_total', 'nightly_prices'];

    protected function casts(): array
    {
        return [
            'guests' => 'integer',
            'price_total' => 'decimal:2',
            'nightly_prices' => 'array',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }
}
