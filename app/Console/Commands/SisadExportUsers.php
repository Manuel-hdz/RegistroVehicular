<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Corre en una PC de la red interna. Lee bd_usuarios de SISAD (sin contraseñas)
 * y deja un archivo JSON para cargarlo en Hostinger con sisad:importar-usuarios.
 */
class SisadExportUsers extends Command
{
    protected $signature = 'sisad:exportar-usuarios {--output= : Ruta del archivo JSON a generar}';

    protected $description = 'Exporta los usuarios de SISAD (sin contraseñas) a un archivo JSON';

    public function handle(): int
    {
        $db = DB::connection('sisad');

        // Nunca se lee la columna "clave".
        $users = $db->table('usuarios')
            ->select('usuario', 'tipo_usuario', 'depto', 'no_depto', 'activo', 'privilegio')
            ->orderBy('usuario')
            ->get();

        $names = $db->table('credenciales')->select('usuarios_usuario', 'nombre')->get()
            ->groupBy('usuarios_usuario')
            ->map(fn ($rows) => trim((string) $rows->first()->nombre));

        $permissions = $db->table('permisos')
            ->select('usuarios_usuario', 'modulo', 'area', 'seccion', 'estatus')
            ->get()
            ->groupBy('usuarios_usuario');

        $records = $users->map(fn ($user) => [
            'usuario' => trim((string) $user->usuario),
            'nombre' => $names[$user->usuario] ?? null,
            'tipo_usuario' => trim((string) $user->tipo_usuario),
            'depto' => trim((string) $user->depto),
            'no_depto' => $user->no_depto,
            'activo' => trim((string) $user->activo),
            'privilegio' => $user->privilegio,
            'permisos' => ($permissions[$user->usuario] ?? collect())->map(fn ($permission) => [
                'modulo' => trim((string) $permission->modulo),
                'area' => trim((string) $permission->area),
                'seccion' => trim((string) $permission->seccion),
                'estatus' => trim((string) $permission->estatus),
            ])->values()->all(),
        ])->values()->all();

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'usuarios-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        file_put_contents($path, json_encode([
            'source' => 'sisad',
            'type' => 'usuarios',
            'generated_at' => now()->toIso8601String(),
            'users' => $records,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        $this->info(count($records).' usuarios exportados a: '.$path);

        return self::SUCCESS;
    }
}
