<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImageUploadRequest;
use App\Models\RoomType;
use App\Models\RoomTypeImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Fotos de los tipos de habitación. Se guardan en storage/app/public/room-types/{id}/
 * con un nombre aleatorio (nunca el nombre original del archivo).
 */
class RoomTypeImageController extends Controller
{
    /** POST /api/admin/room-types/{id}/images (multipart: image, is_cover) */
    public function store(ImageUploadRequest $request, RoomType $roomType): JsonResponse
    {
        // store() genera un nombre aleatorio y la extensión según el contenido real del archivo.
        $path = $request->file('image')->store("room-types/{$roomType->id}", 'public');

        $image = DB::transaction(function () use ($request, $roomType, $path) {
            $isCover = $request->boolean('is_cover') || ! $roomType->images()->exists();
            if ($isCover) {
                $roomType->images()->update(['is_cover' => false]);
            }

            return $roomType->images()->create([
                'path' => $path,
                'is_cover' => $isCover,
                'sort_order' => (int) $roomType->images()->max('sort_order') + 1,
            ]);
        });

        return response()->json(['id' => $image->id, 'url' => $image->url, 'is_cover' => $image->is_cover, 'uploaded' => true], 201);
    }

    /** POST /api/admin/room-type-images/{id}/cover — la convierte en imagen principal. */
    public function cover(RoomTypeImage $image): Response
    {
        DB::transaction(function () use ($image) {
            RoomTypeImage::where('room_type_id', $image->room_type_id)->update(['is_cover' => false]);
            $image->update(['is_cover' => true]);
        });

        return response()->noContent();
    }

    /** DELETE /api/admin/room-type-images/{id} */
    public function destroy(RoomTypeImage $image): Response
    {
        DB::transaction(function () use ($image) {
            $image->deleteFile();
            $image->delete();

            // Si era la portada, pasa a serlo la siguiente.
            if ($image->is_cover) {
                RoomTypeImage::where('room_type_id', $image->room_type_id)->orderBy('sort_order')->first()?->update(['is_cover' => true]);
            }
        });

        return response()->noContent();
    }
}
