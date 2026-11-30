<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bloqueo de fechas. Sin habitación (room_id NULL) bloquea todo el hotel.
 */
class DateBlock extends Model
{
    protected $fillable = ['room_id', 'start_date', 'end_date', 'reason', 'created_by'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Bloqueos que afectan a una estancia [checkIn, checkOut).
     * El bloqueo cubre las noches start_date…end_date (incluidas), y la
     * estancia las noches checkIn…checkOut-1, así que se solapan cuando
     * start_date < checkOut y end_date >= checkIn.
     */
    public function scopeOverlappingStay(Builder $query, string $checkIn, string $checkOut): void
    {
        $query->whereDate('start_date', '<', $checkOut)->whereDate('end_date', '>=', $checkIn);
    }

    public function isWholeHotel(): bool
    {
        return $this->room_id === null;
    }
}
