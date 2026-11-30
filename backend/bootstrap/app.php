<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| Configuración principal de la aplicación
|--------------------------------------------------------------------------
| Laravel 12 define aquí las rutas, el middleware y el manejo de errores.
| Los comandos de app/Console/Commands y los listeners de app/Listeners
| se registran automáticamente.
*/

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Permite que la SPA de React (mismo origen gracias al proxy de Vite)
        // se autentique con cookies de sesión y protección CSRF (Sanctum).
        $middleware->statefulApi();

        // Idioma de cada petición a la API (es / en / de).
        $middleware->api(append: [SetLocale::class]);

        // Alias para proteger las rutas del panel: ->middleware('admin').
        $middleware->alias(['admin' => EnsureAdmin::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // La API siempre responde en JSON (también los errores 401, 403, 404, 422…),
        // aunque el cliente no envíe «Accept: application/json».
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
