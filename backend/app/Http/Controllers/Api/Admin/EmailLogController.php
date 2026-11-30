<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use Illuminate\Http\JsonResponse;

/**
 * Buzón de pruebas: los emails que ha «enviado» la aplicación (en local no salen).
 */
class EmailLogController extends Controller
{
    /** GET /api/admin/emails?page= */
    public function index(): JsonResponse
    {
        $page = EmailLog::query()->with('reservation:id,code')->latest('id')->paginate(25);

        return response()->json([
            'data' => collect($page->items())->map(fn (EmailLog $e) => [
                'id' => $e->id,
                'to' => $e->to_email,
                'subject' => $e->subject,
                'reservation_code' => $e->reservation?->code,
                'created_at' => $e->created_at?->toIso8601String(),
            ]),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /**
     * GET /api/admin/emails/{id}
     * Devuelve el HTML del email. El panel lo muestra dentro de un <iframe sandbox>
     * sin scripts, nunca insertado directamente en la página.
     */
    public function show(EmailLog $email): JsonResponse
    {
        return response()->json([
            'id' => $email->id,
            'to' => $email->to_email,
            'subject' => $email->subject,
            'html' => $email->html_body,
            'created_at' => $email->created_at?->toIso8601String(),
        ]);
    }
}
