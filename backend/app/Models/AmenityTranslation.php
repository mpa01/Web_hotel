<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nombre de un servicio en un idioma.
 */
class AmenityTranslation extends Model
{
    protected $fillable = ['locale', 'name'];

    public function amenity(): BelongsTo
    {
        return $this->belongsTo(Amenity::class);
    }
}
