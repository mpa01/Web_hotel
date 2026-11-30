<?php

use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas de la API (prefijo /api)
|--------------------------------------------------------------------------
| Fase 1: solo el estado de la base de datos.
| Fase 2: autenticación, disponibilidad, reservas, etc.
*/

Route::get('/health', [StatusController::class, 'json']);
