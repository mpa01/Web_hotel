<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Usuarios de prueba. Las contraseñas se cifran con bcrypt al guardarse
 * (cast "hashed" del modelo User). Están en el README para poder probar.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $this->create('Administración AI Hotels', 'admin@aihotels.test', 'Admin1234!', UserRole::Admin, 'es');
        $this->create('Lucía Martín', 'cliente@aihotels.test', 'Cliente1234!', UserRole::Customer, 'es');

        // Clientes extra para que el calendario del admin tenga ocupación.
        $this->create('James Walker', 'james@aihotels.test', 'Cliente1234!', UserRole::Customer, 'en');
        $this->create('Anna Schmidt', 'anna@aihotels.test', 'Cliente1234!', UserRole::Customer, 'de');
        $this->create('Carlos y Elena Ruiz', 'carlos@aihotels.test', 'Cliente1234!', UserRole::Customer, 'es');
    }

    private function create(string $name, string $email, string $password, UserRole $role, string $locale): void
    {
        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'locale' => $locale,
        ]);
        // El rol se asigna aparte porque no es asignable en masa.
        $user->role = $role;
        $user->email_verified_at = now();
        $user->save();
    }
}
