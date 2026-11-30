<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;

/**
 * Prepara la base de datos en un solo paso. Lo ejecuta "npm run dev".
 *
 *  1. Crea la base de datos en MySQL si todavía no existe.
 *  2. Ejecuta las migraciones pendientes.
 *  3. Carga los datos de prueba la primera vez (si no hay usuarios).
 *
 * Uso: php artisan app:install          (normal, conserva los datos)
 *      php artisan app:install --fresh  (borra todo y vuelve a empezar)
 */
class InstallCommand extends Command
{
    protected $signature = 'app:install {--fresh : Borra todas las tablas y vuelve a cargar los datos de prueba}';

    protected $description = 'Crea la base de datos, ejecuta las migraciones y carga los datos de prueba';

    public function handle(): int
    {
        if (! $this->createDatabaseIfMissing()) {
            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            $this->components->warn('Recreando todas las tablas (se pierden los datos actuales)…');
            $this->call('migrate:fresh', ['--force' => true]);
        } else {
            $this->call('migrate', ['--force' => true]);
        }

        // Solo se siembran datos si la base de datos está vacía,
        // para no duplicar nada cada vez que se arranca el proyecto.
        if (User::query()->count() === 0) {
            $this->components->info('Cargando datos de prueba…');
            $this->call('db:seed', ['--force' => true]);
        } else {
            $this->components->info('La base de datos ya tiene datos; no se vuelven a cargar.');
        }

        // Enlace public/storage para servir las fotos que suba el admin.
        if (! file_exists(public_path('storage'))) {
            $this->callSilently('storage:link');
        }

        $this->components->info('Base de datos lista.');

        return self::SUCCESS;
    }

    /**
     * Conecta a MySQL sin elegir base de datos y la crea si falta.
     */
    private function createDatabaseIfMissing(): bool
    {
        $config = config('database.connections.'.config('database.default'));
        $database = (string) ($config['database'] ?? '');

        // El nombre va dentro de la sentencia SQL, así que solo se aceptan
        // letras, números y guiones bajos (evita cualquier inyección).
        if (! preg_match('/^[A-Za-z0-9_]{1,64}$/', $database)) {
            $this->components->error("El nombre de base de datos «{$database}» no es válido. Revisa DB_DATABASE en backend/.env.");

            return false;
        }

        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;port=%s', $config['host'], $config['port']),
                $config['username'],
                $config['password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5],
            );
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (PDOException $e) {
            $this->components->error('No se puede conectar con MySQL: '.$e->getMessage());
            $this->line('  · ¿Está MySQL arrancado? En Laragon pulsa «Iniciar todo».');
            $this->line('  · ¿Tiene contraseña tu usuario root? Ponla en DB_PASSWORD dentro de backend/.env.');

            return false;
        }

        // Fuerza a Laravel a reconectar ahora que la base de datos existe.
        DB::purge();

        return true;
    }
}
