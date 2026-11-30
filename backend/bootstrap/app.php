<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

/*
|--------------------------------------------------------------------------
| Configuración principal de la aplicación
|--------------------------------------------------------------------------
| Laravel 12 define aquí las rutas, el middleware y el manejo de errores.
| Los comandos de app/Console/Commands se registran automáticamente.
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
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
