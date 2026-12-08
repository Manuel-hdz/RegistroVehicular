<?php

namespace App\Console\Commands;

use App\Services\Sisad\SisadRequisitionImporter;
use Illuminate\Console\Command;

/**
 * Corre en Hostinger por SSH. Sin --aplicar solo muestra lo que haría.
 * Se puede repetir: las requisiciones ya importadas se actualizan con el estado de SISAD.
 */
class SisadImportRequisitions extends Command
{
    protected $signature = 'sisad:importar-requisiciones
        {archivo : Archivo JSON generado por sisad:exportar-requisiciones}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}
        {--detalle : Muestra la tabla con cada requisición}';

    protected $description = 'Carga las requisiciones exportadas de SISAD (abiertas + historial reciente)';

    public function handle(SisadRequisitionImporter $importer): int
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

        if (($payload['source'] ?? null) !== 'sisad' || ($payload['type'] ?? null) !== 'requisiciones' || ! is_array($payload['requisitions'] ?? null)) {
            $this->error('El archivo no es una exportación de requisiciones de SISAD.');

            return self::FAILURE;
        }

        $apply = (bool) $this->option('aplicar');

        try {
            $result = $importer->import($payload['requisitions'], $apply);
        } catch (\RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($this->option('detalle')) {
            $this->table(
                ['Base', 'Folio SISAD', 'Folio', 'Estado SISAD', 'Estatus', 'Resultado', 'Detalle'],
                array_map(fn ($row) => array_values($row), $result['rows'])
            );
        }

        $byDatabase = [];
        foreach ($result['rows'] as $row) {
            $byDatabase[$row['base']][$row['estado']] = ($byDatabase[$row['base']][$row['estado']] ?? 0) + 1;
        }
        ksort($byDatabase);
        $this->table(
            ['Base', 'Nuevas', 'Actualizadas', 'Sin cambios', 'Omitidas'],
            array_map(fn ($base, $counts) => [
                $base, $counts['nueva'] ?? 0, $counts['actualizada'] ?? 0, $counts['sin cambios'] ?? 0, $counts['omitida'] ?? 0,
            ], array_keys($byDatabase), $byDatabase)
        );

        foreach ($result['summary'] as $status => $count) {
            $this->line(str_pad($status, 14).': '.$count);
        }

        if ($result['unmapped_databases'] !== []) {
            $this->warn('Bases de SISAD sin departamento (agrégalas en config/sisad.php; mientras tanto solo las ve Sistemas):');
            foreach ($result['unmapped_databases'] as $database => $count) {
                $this->warn("  - {$database} ({$count})");
            }
        }

        if ($result['unknown_states'] !== []) {
            $this->warn('Estados de SISAD sin equivalencia (se cargaron como "Enviada a compras"):');
            foreach ($result['unknown_states'] as $state => $count) {
                $this->warn('  - '.($state === '' ? '(vacío)' : $state)." ({$count})");
            }
        }

        $apply
            ? $this->info('Cambios guardados.')
            : $this->comment('Simulación: no se guardó nada. Repite con --aplicar para cargar las requisiciones.');

        return self::SUCCESS;
    }
}
