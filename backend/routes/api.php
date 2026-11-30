<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\RoomTypeController;
use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas de la API (prefijo /api)
|--------------------------------------------------------------------------
| Antes de iniciar sesión, el frontend pide GET /sanctum/csrf-cookie
| (ruta que añade Sanctum) para recibir la cookie XSRF-TOKEN.
| Todas las respuestas salen en el idioma de Accept-Language o ?lang=.
*/

// Estado de la base de datos (fase 1).
Route::get('/health', [StatusController::class, 'json']);

/* ---------- Públicas ---------- */

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:password-reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password-reset');

Route::get('/room-types', [RoomTypeController::class, 'index']);
Route::get('/room-types/{slug}', [RoomTypeController::class, 'show']);

Route::get('/availability', [AvailabilityController::class, 'search']);
Route::get('/availability/{slug}/rooms', [AvailabilityController::class, 'rooms']);

/* ---------- Con sesión iniciada ---------- */

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::patch('/me', [AuthController::class, 'update']);

    // Las reservas se identifican por su código: /api/reservations/AIH-7K2Q9X
    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::post('/reservations', [ReservationController::class, 'store']);
    Route::get('/reservations/{reservation:code}', [ReservationController::class, 'show']);
    Route::get('/reservations/{reservation:code}/cancellation-quote', [ReservationController::class, 'cancellationQuote']);
    Route::post('/reservations/{reservation:code}/cancel', [ReservationController::class, 'cancel']);

    // Panel de administración (fase 4).
    Route::middleware('admin')->prefix('admin')->group(function () {
        //
    });
});
