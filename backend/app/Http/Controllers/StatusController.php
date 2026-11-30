<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\RoomType;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

/**
 * Página de estado del backend: confirma que la base de datos está creada
 * y muestra cuántos registros tiene cada tabla. Útil para probar la fase 1.
 */
class StatusController extends Controller
{
    /** Tablas que se muestran, con su descripción. */
    private const TABLES = [
        'users' => 'Usuarios',
        'room_types' => 'Tipos de habitación',
        'room_type_translations' => 'Textos de tipos (ES/EN/DE)',
        'room_type_images' => 'Imágenes de tipos',
        'amenities' => 'Servicios',
        'amenity_room_type' => 'Servicios por tipo',
        'rooms' => 'Habitaciones',
        'seasons' => 'Temporadas',
        'season_prices' => 'Precios por temporada',
        'date_blocks' => 'Bloqueos de fechas',
        'reservations' => 'Reservas',
        'reservation_rooms' => 'Habitaciones reservadas',
        'payments' => 'Pagos y reembolsos',
        'email_logs' => 'Emails (buzón de pruebas)',
    ];

    public function json(): JsonResponse
    {
        return response()->json($this->collect());
    }

    public function page(): View
    {
        return view('status', $this->collect());
    }

    /**
     * Reúne los datos de estado. Si la base de datos no responde, lo indica
     * en lugar de mostrar un error.
     *
     * @return array<string, mixed>
     */
    private function collect(): array
    {
        try {
            $counts = [];
            foreach (self::TABLES as $table => $label) {
                $counts[] = ['table' => $table, 'label' => $label, 'rows' => DB::table($table)->count()];
            }

            $roomTypes = RoomType::query()
                ->with('translations')
                ->withCount('rooms')
                ->orderBy('sort_order')
                ->get()
                ->map(fn (RoomType $t) => [
                    'name' => $t->translated('name', 'es'),
                    'capacity' => $t->capacity,
                    'rooms' => $t->rooms_count,
                    'base_price' => $t->base_price,
                ]);

            $upcoming = Reservation::query()
                ->where('status', ReservationStatus::Confirmed->value)
                ->whereDate('check_in', '>=', today())
                ->count();

            return ['ok' => true, 'counts' => $counts, 'roomTypes' => $roomTypes, 'upcoming' => $upcoming, 'error' => null];
        } catch (Throwable $e) {
            return ['ok' => false, 'counts' => [], 'roomTypes' => [], 'upcoming' => 0, 'error' => $e->getMessage()];
        }
    }
}
