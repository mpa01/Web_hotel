<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Registro, inicio y cierre de sesión con Sanctum en modo SPA.
 *
 * Flujo del frontend:
 *   1. GET /sanctum/csrf-cookie  → recibe la cookie XSRF-TOKEN.
 *   2. POST /api/login           → Laravel crea la sesión (cookie httpOnly).
 *   3. Las siguientes peticiones van autenticadas con esa cookie.
 * No se guardan tokens en localStorage, así un ataque XSS no puede robarlos.
 */
class AuthController extends Controller
{
    /** POST /api/register — crea la cuenta de cliente e inicia sesión. */
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],     // el cast «hashed» la cifra con bcrypt
            'phone' => $data['phone'] ?? null,
            'locale' => $data['locale'] ?? app()->getLocale(),
        ]);
        $user->role = UserRole::Customer;        // se asigna aparte: «role» no es asignable en masa
        $user->save();

        Auth::guard('web')->login($user);
        $request->session()->regenerate();       // nueva sesión: evita la fijación de sesión

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    /** POST /api/login */
    public function login(LoginRequest $request): UserResource
    {
        $credentials = $request->safe()->only(['email', 'password']);

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            // Mismo mensaje si el email no existe o la contraseña es incorrecta:
            // así no se revela qué emails están registrados.
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $request->session()->regenerate();

        return new UserResource($request->user());
    }

    /** POST /api/logout */
    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    /** GET /api/me — usuario conectado (el frontend lo usa al cargar la página). */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /** PATCH /api/me — cambia nombre, teléfono o idioma. */
    public function update(UpdateProfileRequest $request): UserResource
    {
        $user = $request->user();
        $user->fill($request->validated())->save();

        return new UserResource($user);
    }
}
