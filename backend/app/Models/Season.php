<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Temporada con precios propios (alta, baja, Navidad…).
 */
class Season extends Model
{
    protected $fillable = ['name', 'start_date', 'end_date'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function prices(): HasMany
    {
        return $this->hasMany(SeasonPrice::class);
    }

    /**
     * Temporadas que tocan el rango de fechas dado (ambos extremos incluidos).
     * Se usa para calcular precios y para impedir temporadas solapadas.
     */
    public function scopeTouching(Builder $query, string $from, string $to): void
    {
        $query->whereDate('start_date', '<=', $to)->whereDate('end_date', '>=', $from);
    }
}
