<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Cliente o administrador del hotel.
 *
 * Implementa HasLocalePreference: los emails que se le envían (p. ej. la
 * recuperación de contraseña) salen en su idioma.
 */
class User extends Authenticatable implements HasLocalePreference
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'phone', 'locale'];

    // "role" no es asignable en masa: un cliente no puede hacerse admin
    // enviando role=admin en un formulario.

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',   // se cifra con bcrypt automáticamente al asignarla
            'role' => UserRole::class,
        ];
    }

    /** Idioma de los emails y notificaciones de este usuario. */
    public function preferredLocale(): string
    {
        return $this->locale ?: config('hotel.locales')[0];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
