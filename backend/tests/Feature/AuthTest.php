<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Registro, inicio de sesión, perfil y recuperación de contraseña.
 */
class AuthTest extends TestCase
{
    public function test_un_cliente_se_registra_y_queda_conectado(): void
    {
        $response = $this->withHeaders($this->spaHeaders())->postJson('/api/register', [
            'name' => 'Ana López',
            'email' => 'ANA@Ejemplo.com',
            'password' => 'Playa2027',
            'password_confirmation' => 'Playa2027',
            'locale' => 'de',
            'role' => 'admin',   // intento de hacerse administrador: debe ignorarse
        ]);

        $response->assertCreated()->assertJson([
            'email' => 'ana@ejemplo.com',   // se guarda en minúsculas
            'role' => 'customer',
            'is_admin' => false,
            'locale' => 'de',
        ]);

        $user = User::firstWhere('email', 'ana@ejemplo.com');
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertNotSame('Playa2027', $user->password);         // nunca en texto plano
        $this->assertTrue(Hash::check('Playa2027', $user->password)); // bcrypt
        $this->assertAuthenticatedAs($user);
    }

    public function test_el_registro_valida_los_datos_y_responde_en_el_idioma_pedido(): void
    {
        $this->makeUser(email: 'repetido@test.test');

        $this->postJson('/api/register', [
            'name' => 'A',
            'email' => 'repetido@test.test',
            'password' => 'solo-letras',
            'password_confirmation' => 'otra',
        ], ['Accept-Language' => 'es-ES,es;q=0.9'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password'])
            ->assertJsonPath('errors.email.0', 'Ya existe una cuenta con el email indicado.');

        $this->postJson('/api/register?lang=de', ['email' => 'no-es-un-email'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'E-Mail-Adresse muss eine gültige E-Mail-Adresse sein.');
    }

    public function test_inicio_y_cierre_de_sesion(): void
    {
        $user = $this->makeUser();

        $this->withHeaders($this->spaHeaders())
            ->postJson('/api/login', ['email' => 'CLIENTE@test.test', 'password' => 'Secreto123'])
            ->assertOk()
            ->assertJsonPath('email', 'cliente@test.test');
        $this->assertAuthenticatedAs($user);

        $this->withHeaders($this->spaHeaders())->getJson('/api/me')->assertOk()->assertJsonPath('id', $user->id);

        $this->withHeaders($this->spaHeaders())->postJson('/api/logout')->assertNoContent();
        $this->assertGuest('web');
    }

    public function test_credenciales_incorrectas_con_mensaje_generico(): void
    {
        $this->makeUser();

        $this->withHeaders($this->spaHeaders())
            ->postJson('/api/login', ['email' => 'cliente@test.test', 'password' => 'Mala1234'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'El email o la contraseña no son correctos.');
        $this->assertGuest('web');
    }

    public function test_el_login_se_bloquea_tras_demasiados_intentos(): void
    {
        $this->makeUser();
        $attempts = config('hotel.login_attempts_per_minute');

        for ($i = 0; $i < $attempts; $i++) {
            $this->withHeaders($this->spaHeaders())
                ->postJson('/api/login', ['email' => 'cliente@test.test', 'password' => 'Mala1234'])
                ->assertUnprocessable();
        }

        $this->withHeaders($this->spaHeaders())
            ->postJson('/api/login', ['email' => 'cliente@test.test', 'password' => 'Secreto123'])
            ->assertTooManyRequests();
    }

    public function test_las_rutas_privadas_exigen_sesion(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->getJson('/api/reservations')->assertUnauthorized();
    }

    public function test_el_cliente_cambia_su_idioma_y_telefono_pero_no_su_rol(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->patchJson('/api/me', [
            'locale' => 'en',
            'phone' => '+34 600 123 456',
            'role' => 'admin',
        ])->assertOk()->assertJson(['locale' => 'en', 'phone' => '+34 600 123 456', 'role' => 'customer']);

        $this->actingAs($user)->patchJson('/api/me', ['locale' => 'fr'])
            ->assertUnprocessable()->assertJsonValidationErrors('locale');
    }

    public function test_recuperar_contrasena_deja_el_enlace_en_el_buzon_de_pruebas(): void
    {
        $user = $this->makeUser();
        $user->update(['locale' => 'de']);

        $this->postJson('/api/forgot-password', ['email' => 'cliente@test.test'])
            ->assertOk()->assertJsonStructure(['message']);

        // El email se ha guardado en el Buzón de pruebas, en el idioma del cliente.
        $log = EmailLog::sole();
        $this->assertSame('cliente@test.test', $log->to_email);
        $this->assertSame('Dein Passwort bei AI Hotels zurücksetzen', $log->subject);
        $this->assertStringContainsString('http://localhost:5173/reset-password?token=', $log->html_body);

        // Un email que no existe recibe la misma respuesta y no genera ningún email.
        $this->postJson('/api/forgot-password', ['email' => 'nadie@test.test'])->assertOk();
        $this->assertSame(1, EmailLog::count());
    }

    public function test_restablecer_la_contrasena_con_el_token(): void
    {
        $user = $this->makeUser();
        $token = Password::createToken($user);

        $this->postJson('/api/reset-password', [
            'token' => 'token-falso', 'email' => 'cliente@test.test',
            'password' => 'Nueva2027', 'password_confirmation' => 'Nueva2027',
        ])->assertUnprocessable();

        $this->postJson('/api/reset-password', [
            'token' => $token, 'email' => 'cliente@test.test',
            'password' => 'Nueva2027', 'password_confirmation' => 'Nueva2027',
        ])->assertOk();

        $this->assertTrue(Hash::check('Nueva2027', $user->fresh()->password));
    }
}
