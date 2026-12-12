<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\SystemAudit;
use Illuminate\Console\Command;

/** Pone una contraseña temporal a las cuentas que aún no la han cambiado (no activadas); siguen obligadas a cambiarla al entrar. */
class SetTemporaryPassword extends Command
{
    protected $signature = 'app:temporary-password {--dry-run : Solo muestra cuántas cuentas cambiarían}';

    protected $description = 'Asigna una contraseña temporal a las cuentas que aún no han cambiado su contraseña';

    public function handle(SystemAudit $audit): int
    {
        $users = User::query()->where('must_change_password', true)->orderBy('username')->get();
        $this->info($users->count().' cuentas sin activar (aún no cambian su contraseña).');

        if ($this->option('dry-run') || $users->isEmpty()) {
            return self::SUCCESS;
        }

        // Se pide en pantalla para que no quede en el historial de la terminal ni en el repositorio.
        $password = (string) $this->secret('Contraseña temporal');
        if ($password === '' || $password !== $this->secret('Repite la contraseña temporal')) {
            $this->error('Las contraseñas no coinciden o están vacías. No se cambió nada.');

            return self::FAILURE;
        }

        foreach ($users as $user) {
            $user->forceFill(['password' => $password, 'must_change_password' => true])->save();
        }

        $audit->record('temporary_password_set', 'Contraseña temporal asignada a '.$users->count().' cuentas sin activar.', ['subject_type' => 'users']);
        $this->info('Listo: '.$users->count().' cuentas con contraseña temporal. Deberán cambiarla al entrar.');

        return self::SUCCESS;
    }
}
