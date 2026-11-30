<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deja pasar solo a usuarios administradores (rutas /api/admin/*).
 * Se usa siempre después de auth:sanctum, así que el usuario ya está identificado.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAdmin()) {
            abort(403, __('messages.admin_only'));
        }

        return $next($request);
    }
}
