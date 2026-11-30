<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReservationStatusRequest;
use App\Http\Resources\ReservationResource;
use App\Models\Payment;
use App\Models\Reservation;
use App\Services\CancellationPolicy;
use App\Services\ReservationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Reservas en el panel: listado con filtros, detalle y cambio de estado.
 */
class ReservationController extends Controller
{
    public function __construct(
        private readonly ReservationService $reservations,
        private readonly CancellationPolicy $cancellation,
    ) {}

    /**
     * GET /api/admin/reservations?status=&q=&from=&to=&page=
     *  - q: código, nombre o email del cliente;
     *  - from/to: estancias que tocan ese rango de fechas.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', Rule::enum(ReservationStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $page = Reservation::query()
            ->with('user:id,name,email', 'rooms.room:id,number')
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('q'), function (Builder $q, string $text) {
                // Búsqueda con parámetros enlazados (nunca se concatena el texto en el SQL).
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $text).'%';
                $q->where(fn ($w) => $w->where('code', 'like', $like)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like)));
            })
            ->when($request->input('from'), fn ($q, $from) => $q->whereDate('check_out', '>', $from))
            ->when($request->input('to'), fn ($q, $to) => $q->whereDate('check_in', '<=', $to))
            ->orderByDesc('check_in')
            ->paginate(20);

        return response()->json([
            'data' => collect($page->items())->map(fn (Reservation $r) => [
                'code' => $r->code,
                'status' => $r->status->value,
                'is_expired' => $r->status === ReservationStatus::PendingPayment && $r->expires_at?->isPast(),
                'check_in' => $r->check_in->toDateString(),
                'check_out' => $r->check_out->toDateString(),
                'nights' => $r->nights(),
                'guests' => $r->guests,
                'total_amount' => $r->total_amount,
                'customer' => ['name' => $r->user->name, 'email' => $r->user->email],
                'rooms' => $r->rooms->map(fn ($line) => $line->room->number)->values(),
            ]),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /** GET /api/admin/reservations/{code} */
    public function show(Request $request, Reservation $reservation): JsonResponse
    {
        return response()->json($this->detail($request, $reservation));
    }

    /**
     * PATCH /api/admin/reservations/{code}/status  { status, refund? }
     * Al cancelar, refund = "policy" (100 % / 75 % según el plazo) o "full" (100 %).
     */
    public function updateStatus(ReservationStatusRequest $request, Reservation $reservation): JsonResponse
    {
        $next = ReservationStatus::from($request->input('status'));

        $reservation = $next === ReservationStatus::Cancelled
            ? $this->reservations->cancelByAdmin($reservation, $request->input('refund') === 'full')
            : $this->reservations->changeStatus($reservation, $next);

        return response()->json($this->detail($request, $reservation));
    }

    /** Detalle para el panel: datos de la reserva, cliente, pagos, cambios posibles y reembolsos posibles. */
    private function detail(Request $request, Reservation $reservation): array
    {
        $reservation->load('user', 'rooms.room', 'rooms.roomType.translations', 'payments');
        app()->setLocale('es'); // los nombres de los tipos, en español en el panel

        $quote = $this->cancellation->quote($reservation);

        return [
            ...(new ReservationResource($reservation))->toArray($request),
            'locale' => $reservation->locale,
            // Cambios posibles ahora: el check-in y el «no presentado», solo desde el día de llegada.
            'allowed_transitions' => array_values(array_map(
                fn (ReservationStatus $s) => $s->value,
                array_filter(
                    $reservation->status->allowedTransitions(),
                    fn (ReservationStatus $s) => ! in_array($s, [ReservationStatus::CheckedIn, ReservationStatus::NoShow], true)
                        || $this->reservations->arrivalDayReached($reservation),
                ),
            )),
            // Lo que se devolvería si el hotel cancela ahora, según la opción elegida.
            'cancellation' => [
                'policy' => ['penalty' => $quote['penalty'], 'refund' => $quote['refund'], 'free' => $quote['free']],
                'full' => ['penalty' => '0.00', 'refund' => $quote['paid']],
            ],
            'payments' => $reservation->payments->sortBy('id')->values()->map(fn (Payment $p) => [
                'type' => $p->type->value,
                'status' => $p->status->value,
                'amount' => $p->amount,
                'card' => $p->card_last4 ? "{$p->card_brand} ···· {$p->card_last4}" : null,
                'reference' => $p->reference,
                'created_at' => $p->created_at?->toIso8601String(),
            ]),
        ];
    }
}
