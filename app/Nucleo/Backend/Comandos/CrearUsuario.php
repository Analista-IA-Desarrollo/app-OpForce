<?php

namespace App\Nucleo\Backend\Comandos;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Crea un usuario o restablece la contraseña de uno existente.
 *
 * Uso: php artisan usuario:crear
 */
class CrearUsuario extends Command
{
    protected $signature = 'usuario:crear
                            {--rol=admin : Rol a asignar (admin, owner, empleado, ...)}';

    protected $description = 'Crea un usuario para ingresar al aplicativo o restablece su contraseña';

    public function handle(): int
    {
        $username = trim($this->ask('Usuario (con el que se inicia sesión)'));
        if ($username === '') {
            $this->error('El usuario es obligatorio.');

            return self::FAILURE;
        }

        $user = User::withTrashed()->where('username', $username)->first();

        if ($user) {
            $this->warn("El usuario '{$username}' ya existe ({$user->name}).");
            if (! $this->confirm('¿Deseas restablecer su contraseña?', true)) {
                return self::SUCCESS;
            }
        } else {
            $user = new User;
            $user->username = $username;
            $user->name = $this->ask('Nombre completo');
            $user->cedula = $this->ask('Cédula');
            $user->email = $this->ask('Correo electrónico');
        }

        do {
            $password = $this->secret('Contraseña (mínimo 8 caracteres)');
            $confirm = $this->secret('Repite la contraseña');
            if (strlen((string) $password) < 8) {
                $this->error('La contraseña debe tener al menos 8 caracteres.');
            } elseif ($password !== $confirm) {
                $this->error('Las contraseñas no coinciden.');
            }
        } while (strlen((string) $password) < 8 || $password !== $confirm);

        $user->password = Hash::make($password);
        $user->password_changed_at = Carbon::now();
        $user->email_verified_at = Carbon::now();
        $user->save();

        if ($user->trashed()) {
            $user->restore();
        }

        $rol = $this->option('rol');
        if ($rol && Role::where('name', $rol)->exists()) {
            if (! $user->hasRole($rol)) {
                $user->assignRole($rol);
            }
            $this->info("Rol asignado: {$rol}");
        } elseif ($rol) {
            $this->warn("El rol '{$rol}' no existe. Roles disponibles: ".Role::pluck('name')->implode(', '));
        }

        $this->info("Listo. Ingresa en https://localhost:8443 con el usuario '{$user->username}'.");

        return self::SUCCESS;
    }
}
