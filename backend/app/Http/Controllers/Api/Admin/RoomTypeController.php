<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoomTypeRequest;
use App\Models\RoomType;
use App\Models\RoomTypeImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * CRUD de tipos de habitación (panel de administración).
 * A diferencia de la web pública, aquí se devuelven los textos en los 3 idiomas.
 */
class RoomTypeController extends Controller
{
    /** GET /api/admin/room-types */
    public function index(): JsonResponse
    {
        $types = RoomType::query()
            ->with('translations', 'images', 'amenities:id')
            ->withCount('rooms')
            ->orderBy('sort_order')
            ->get();

        return response()->json($types->map(fn (RoomType $t) => $this->present($t)));
    }

    /** GET /api/admin/room-types/{id} */
    public function show(RoomType $roomType): JsonResponse
    {
        $roomType->load('translations', 'images', 'amenities:id')->loadCount('rooms');

        return response()->json($this->present($roomType));
    }

    /** POST /api/admin/room-types */
    public function store(RoomTypeRequest $request): JsonResponse
    {
        $type = DB::transaction(fn () => $this->save(new RoomType, $request->validated()));

        return response()->json($this->present($type), 201);
    }

    /** PUT /api/admin/room-types/{id} */
    public function update(RoomTypeRequest $request, RoomType $roomType): JsonResponse
    {
        $type = DB::transaction(fn () => $this->save($roomType, $request->validated()));

        return response()->json($this->present($type));
    }

    /**
     * DELETE /api/admin/room-types/{id}
     * Solo si no tiene habitaciones (ni, por tanto, reservas). Si no, mejor desactivarlo.
     */
    public function destroy(RoomType $roomType): Response
    {
        if ($roomType->rooms()->exists() || DB::table('reservation_rooms')->where('room_type_id', $roomType->id)->exists()) {
            throw ValidationException::withMessages([
                'room_type' => 'No se puede borrar un tipo que tiene habitaciones o reservas. Desactívalo para que no salga en la web.',
            ]);
        }

        DB::transaction(function () use ($roomType) {
            $roomType->images->each(fn (RoomTypeImage $img) => $img->deleteFile());
            $roomType->delete(); // traducciones, imágenes, precios y servicios se borran en cascada
        });

        return response()->noContent();
    }

    /** Guarda los datos, los textos de cada idioma y los servicios. */
    private function save(RoomType $type, array $data): RoomType
    {
        $type->fill([
            'slug' => $data['slug'],
            'capacity' => $data['capacity'],
            'size_m2' => $data['size_m2'],
            'base_price' => $data['base_price'],
            'is_active' => $data['is_active'],
            'sort_order' => $data['sort_order'] ?? 0,
        ])->save();

        foreach (config('hotel.locales') as $locale) {
            $type->translations()->updateOrCreate(['locale' => $locale], $data['translations'][$locale]);
        }

        $type->amenities()->sync($data['amenity_ids'] ?? []);

        return $type->load('translations', 'images', 'amenities:id')->loadCount('rooms');
    }

    /** Formato JSON de un tipo para el panel. */
    private function present(RoomType $t): array
    {
        return [
            'id' => $t->id,
            'slug' => $t->slug,
            'name' => $t->translated('name', 'es'),
            'capacity' => $t->capacity,
            'size_m2' => $t->size_m2,
            'base_price' => $t->base_price,
            'is_active' => $t->is_active,
            'sort_order' => $t->sort_order,
            'rooms_count' => $t->rooms_count,
            'amenity_ids' => $t->amenities->pluck('id')->values(),
            'translations' => $t->translations->mapWithKeys(fn ($tr) => [$tr->locale => [
                'name' => $tr->name,
                'short_description' => $tr->short_description,
                'description' => $tr->description,
                'bed_description' => $tr->bed_description,
            ]]),
            'images' => $t->images->map(fn (RoomTypeImage $i) => [
                'id' => $i->id, 'url' => $i->url, 'is_cover' => $i->is_cover, 'uploaded' => $i->isUploaded(),
            ])->values(),
        ];
    }
}
