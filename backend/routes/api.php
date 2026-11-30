<?php

use App\Http\Controllers\Api\Admin;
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
    Route::post('/reservations/{reservation:code}/pay', [ReservationController::class, 'pay'])->middleware('throttle:payments');

    // Panel de administración: solo usuarios con rol admin (middleware EnsureAdmin).
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', Admin\DashboardController::class);
        Route::get('/calendar', Admin\CalendarController::class);

        Route::apiResource('room-types', Admin\RoomTypeController::class)->parameters(['room-types' => 'roomType']);
        Route::post('/room-types/{roomType}/images', [Admin\RoomTypeImageController::class, 'store']);
        Route::post('/room-type-images/{image}/cover', [Admin\RoomTypeImageController::class, 'cover']);
        Route::delete('/room-type-images/{image}', [Admin\RoomTypeImageController::class, 'destroy']);

        Route::apiResource('rooms', Admin\RoomController::class)->except('show');
        Route::apiResource('amenities', Admin\AmenityController::class)->except('show');
        Route::apiResource('seasons', Admin\SeasonController::class)->except('show');
        Route::apiResource('date-blocks', Admin\DateBlockController::class)->only(['index', 'store', 'destroy'])
            ->parameters(['date-blocks' => 'dateBlock']);

        Route::get('/reservations', [Admin\ReservationController::class, 'index']);
        Route::get('/reservations/{reservation:code}', [Admin\ReservationController::class, 'show']);
        Route::patch('/reservations/{reservation:code}/status', [Admin\ReservationController::class, 'updateStatus']);

        Route::get('/emails', [Admin\EmailLogController::class, 'index']);
        Route::get('/emails/{email}', [Admin\EmailLogController::class, 'show']);
    });
});
