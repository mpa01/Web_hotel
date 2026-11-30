<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Reserva de un cliente. Puede incluir una o varias habitaciones (reservation_rooms).
 */
class Reservation extends Model
{
    protected $fillable = [
        'code', 'user_id', 'check_in', 'check_out', 'guests', 'status',
        'total_amount', 'penalty_amount', 'refunded_amount', 'locale',
        'special_requests', 'expires_at', 'confirmed_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'check_in' => 'date',
            'check_out' => 'date',
            'guests' => 'integer',
            'status' => ReservationStatus::class,
            'total_amount' => 'decimal:2',
            'penalty_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(ReservationRoom::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Número de noches de la estancia. */
    public function nights(): int
    {
        return (int) $this->check_in->diffInDays($this->check_out);
    }

    /**
     * Reservas que ocupan habitación ahora mismo: confirmadas, en curso, o
     * pendientes de pago cuya retención de 15 minutos no ha caducado.
     */
    public function scopeOccupying(Builder $query): void
    {
        $query->where(function (Builder $q) {
            $q->whereIn('status', [ReservationStatus::Confirmed->value, ReservationStatus::CheckedIn->value])
                ->orWhere(function (Builder $q) {
                    $q->where('status', ReservationStatus::PendingPayment->value)
                        ->where('expires_at', '>', now());
                });
        });
    }

    /**
     * Reservas que se solapan con la estancia [checkIn, checkOut).
     * Dos estancias se solapan si una empieza antes de que acabe la otra.
     */
    public function scopeOverlapping(Builder $query, string $checkIn, string $checkOut): void
    {
        $query->whereDate('check_in', '<', $checkOut)->whereDate('check_out', '>', $checkIn);
    }

    /** Código legible y único para el cliente, p. ej. «AIH-7K2Q9X». */
    public static function generateCode(): string
    {
        do {
            $code = 'AIH-'.Str::upper(Str::random(6));
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }
}
