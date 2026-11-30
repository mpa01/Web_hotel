<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Recuperación de contraseña.
 *
 * El email con el enlace no se envía de verdad: aparece en el Buzón de
 * pruebas del panel de administración (tabla email_logs). El enlace apunta
 * a la web React: /reset-password?token=…&email=…
 */
class PasswordResetController extends Controller
{
    /** POST /api/forgot-password */
    public function sendLink(ForgotPasswordRequest $request): JsonResponse
    {
        $status = Password::sendResetLink($request->only('email'));

        // Si se ha pedido otro enlace hace muy poco, se avisa de que espere.
        if ($status === Password::RESET_THROTTLED) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        // En el resto de casos (también si el email no existe) se responde lo
        // mismo, para no revelar qué emails están registrados.
        return response()->json(['message' => __('messages.reset_link_sent')]);
    }

    /** POST /api/reset-password */
    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,                 // el cast «hashed» la cifra
                    'remember_token' => Str::random(60),     // cierra las sesiones «recordadas»
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return response()->json(['message' => __($status)]);
    }
}
