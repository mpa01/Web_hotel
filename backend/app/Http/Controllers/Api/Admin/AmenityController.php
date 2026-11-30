<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AmenityRequest;
use App\Models\Amenity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * CRUD de servicios (wifi, desayuno…) con su nombre en los 3 idiomas.
 */
class AmenityController extends Controller
{
    /** GET /api/admin/amenities */
    public function index(): JsonResponse
    {
        $amenities = Amenity::query()->with('translations')->withCount('roomTypes')->orderBy('id')->get();

        return response()->json([
            'icons' => AmenityRequest::ICONS,
            'amenities' => $amenities->map(fn (Amenity $a) => $this->present($a)),
        ]);
    }

    /** POST /api/admin/amenities */
    public function store(AmenityRequest $request): JsonResponse
    {
        $amenity = DB::transaction(fn () => $this->save(new Amenity, $request->validated()));

        return response()->json($this->present($amenity), 201);
    }

    /** PUT /api/admin/amenities/{id} */
    public function update(AmenityRequest $request, Amenity $amenity): JsonResponse
    {
        return response()->json($this->present(DB::transaction(fn () => $this->save($amenity, $request->validated()))));
    }

    /** DELETE /api/admin/amenities/{id} — se quita también de los tipos que lo tenían. */
    public function destroy(Amenity $amenity): Response
    {
        $amenity->delete(); // traducciones y relación con tipos: en cascada

        return response()->noContent();
    }

    private function save(Amenity $amenity, array $data): Amenity
    {
        $amenity->fill(['code' => $data['code'], 'icon' => $data['icon']])->save();
        foreach (config('hotel.locales') as $locale) {
            $amenity->translations()->updateOrCreate(['locale' => $locale], ['name' => $data['translations'][$locale]['name']]);
        }

        return $amenity->load('translations')->loadCount('roomTypes');
    }

    private function present(Amenity $a): array
    {
        return [
            'id' => $a->id,
            'code' => $a->code,
            'icon' => $a->icon,
            'name' => $a->translated('name', 'es'),
            'room_types_count' => $a->room_types_count,
            'translations' => $a->translations->mapWithKeys(fn ($t) => [$t->locale => ['name' => $t->name]]),
        ];
    }
}
