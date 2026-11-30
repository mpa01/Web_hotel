<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Textos de un tipo de habitación en un idioma.
 */
class RoomTypeTranslation extends Model
{
    protected $fillable = ['locale', 'name', 'short_description', 'description', 'bed_description'];

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }
}
