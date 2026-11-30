<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Precio por noche de un tipo de habitación durante una temporada.
 */
class SeasonPrice extends Model
{
    protected $fillable = ['season_id', 'room_type_id', 'price_per_night'];

    protected function casts(): array
    {
        return ['price_per_night' => 'decimal:2'];
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }
}
