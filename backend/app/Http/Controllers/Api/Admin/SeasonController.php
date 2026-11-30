<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SeasonRequest;
use App\Models\Season;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Temporadas y precios por tipo de habitación.
 */
class SeasonController extends Controller
{
    /** GET /api/admin/seasons?past=1 — por defecto, solo las que no han terminado. */
    public function index(Request $request): JsonResponse
    {
        $seasons = Season::query()
            ->with('prices')
            ->unless($request->boolean('past'), fn ($q) => $q->whereDate('end_date', '>=', now(config('hotel.timezone'))->toDateString()))
            ->orderBy('start_date')
            ->get();

        return response()->json($seasons->map(fn (Season $s) => $this->present($s)));
    }

    /** POST /api/admin/seasons */
    public function store(SeasonRequest $request): JsonResponse
    {
        $season = DB::transaction(fn () => $this->save(new Season, $request->validated()));

        return response()->json($this->present($season), 201);
    }

    /** PUT /api/admin/seasons/{id} */
    public function update(SeasonRequest $request, Season $season): JsonResponse
    {
        return response()->json($this->present(DB::transaction(fn () => $this->save($season, $request->validated()))));
    }

    /**
     * DELETE /api/admin/seasons/{id}
     * Las reservas ya hechas guardan su precio noche a noche, así que no cambian.
     */
    public function destroy(Season $season): Response
    {
        $season->delete();

        return response()->noContent();
    }

    private function save(Season $season, array $data): Season
    {
        $season->fill(['name' => $data['name'], 'start_date' => $data['start_date'], 'end_date' => $data['end_date']])->save();

        // Precios: los vacíos se quitan (ese tipo usará su precio base).
        $prices = collect($data['prices'] ?? [])->filter(fn ($p) => $p !== null && $p !== '');
        $season->prices()->whereNotIn('room_type_id', $prices->keys())->delete();
        foreach ($prices as $typeId => $price) {
            $season->prices()->updateOrCreate(['room_type_id' => $typeId], ['price_per_night' => $price]);
        }

        return $season->load('prices');
    }

    private function present(Season $s): array
    {
        return [
            'id' => $s->id,
            'name' => $s->name,
            'start_date' => $s->start_date->toDateString(),
            'end_date' => $s->end_date->toDateString(),
            // { room_type_id: "precio" }
            'prices' => $s->prices->mapWithKeys(fn ($p) => [$p->room_type_id => $p->price_per_night]),
        ];
    }
}
