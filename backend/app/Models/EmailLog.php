<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Copia de un email enviado, para el Buzón de pruebas del panel admin.
 */
class EmailLog extends Model
{
    protected $fillable = ['to_email', 'subject', 'html_body', 'reservation_id'];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }
}
