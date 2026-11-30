<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tipo de habitación (Doble Brisa, Suite Atardecer…): lo que ve y elige el cliente.
 */
class RoomType extends Model
{
    use HasTranslations;

    protected $fillable = ['slug', 'capacity', 'size_m2', 'base_price', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'size_m2' => 'integer',
            'base_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(RoomTypeTranslation::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(RoomTypeImage::class)->orderByDesc('is_cover')->orderBy('sort_order');
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function seasonPrices(): HasMany
    {
        return $this->hasMany(SeasonPrice::class);
    }

    /** Solo los tipos visibles en la web. */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
