<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Imagen de un tipo de habitación.
 *
 * - Las ilustraciones incluidas viven en el frontend: path = «images/rooms/…».
 * - Las fotos que suba el admin se guardan en storage/app/public.
 */
class RoomTypeImage extends Model
{
    protected $fillable = ['path', 'is_cover', 'sort_order'];

    protected $appends = ['url'];

    protected function casts(): array
    {
        return ['is_cover' => 'boolean'];
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    /**
     * URL pública de la imagen, sea una ilustración incluida o una foto subida.
     * Es relativa («/storage/…»): la web la pide a Vite, que la reenvía al
     * backend, así todo sale del mismo origen.
     */
    protected function url(): Attribute
    {
        return Attribute::get(fn () => '/'.($this->isUploaded() ? 'storage/' : '').ltrim($this->path, '/'));
    }

    /** ¿Es una foto subida por el admin (y no una ilustración incluida en el frontend)? */
    public function isUploaded(): bool
    {
        return ! str_starts_with($this->path, 'images/');
    }

    /** Borra el archivo de la foto subida (las ilustraciones incluidas no se tocan). */
    public function deleteFile(): void
    {
        if ($this->isUploaded()) {
            Storage::disk('public')->delete($this->path);
        }
    }
}
