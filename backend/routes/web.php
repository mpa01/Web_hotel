<?php

use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas web
|--------------------------------------------------------------------------
| El backend es una API; la web la sirve React. Esta página de estado
| permite comprobar de un vistazo que la base de datos está lista.
*/

Route::get('/', [StatusController::class, 'page']);
