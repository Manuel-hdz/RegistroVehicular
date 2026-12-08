<?php

namespace App\Console\Commands;

use App\Services\Sisad\SisadUserImporter;
use Illuminate\Console\Command;

/**
 * Corre en Hostinger por SSH. Sin --aplicar solo muestra lo que haría.
 */
class SisadImportUsers extends Command
{
    protected $signature = 'sisad:importar-usuarios
        {archivo : Archivo JSON generado por sisad:exportar-usuarios}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Crea los usuarios de SISAD en este sistema, sin contraseñas y con cambio obligatorio';

    public function handle(SisadUserImporter $importer): int
    {
        $path = $this->argument('archivo');
        if (! is_file($path)) {
            $this->error('No se encontró el archivo: '.$path);

            return self::FAILURE;
        }

        try {
            $payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            $this->error('El archivo no es un JSON válido: '.$exception->getMessage());

            return self::FAILURE;
        }

        if (($payload['source'] ?? null) !== 'sisad' || ($payload['type'] ?? null) !== 'usuarios' || ! is_array($payload['users'] ?? null)) {
            $this->error('El archivo no es una exportación de usuarios de SISAD.');

            return self::FAILURE;
        }

        $apply = (bool) $this->option('aplicar');
        $result = $importer->import($payload['users'], $apply);

        $this->table(
            ['Usuario', 'Nombre', 'Depto SISAD', 'Departamento', 'Rol', 'Activo', 'Estado', 'Detalle'],
            array_map(fn ($row) => [
                $row['usuario'], $row['nombre'], $row['depto_sisad'], $row['departamento'],
                $row['rol'], $row['activo'], $row['estado'], $row['detalle'],
            ], $result['rows'])
        );

        foreach ($result['summary'] as $status => $count) {
            $this->line(str_pad($status, 14).': '.$count);
        }

        if ($result['unmapped_departments'] !== []) {
            $this->warn('Departamentos de SISAD sin equivalencia (agrégalos en config/sisad.php):');
            foreach ($result['unmapped_departments'] as $department => $count) {
                $this->warn("  - {$department} ({$count})");
            }
        }

        $apply
            ? $this->info('Cambios guardados.')
            : $this->comment('Simulación: no se guardó nada. Repite con --aplicar para crear los usuarios.');

        return self::SUCCESS;
    }
}
