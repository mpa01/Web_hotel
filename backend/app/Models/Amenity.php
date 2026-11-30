<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Servicio incluido en una habitación (wifi, desayuno, jacuzzi…).
 */
class Amenity extends Model
{
    use HasTranslations;

    protected $fillable = ['code', 'icon'];

    public function translations(): HasMany
    {
        return $this->hasMany(AmenityTranslation::class);
    }

    public function roomTypes(): BelongsToMany
    {
        return $this->belongsToMany(RoomType::class);
    }
}
