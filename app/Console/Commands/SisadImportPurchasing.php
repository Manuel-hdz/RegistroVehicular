<?php

namespace App\Console\Commands;

use App\Services\Sisad\SisadPurchasingImporter;
use Illuminate\Console\Command;

/**
 * Corre en Hostinger por SSH, después de sisad:importar-requisiciones (los pedidos se ligan
 * a esas requisiciones). Sin --aplicar solo muestra lo que haría. Se puede repetir.
 */
class SisadImportPurchasing extends Command
{
    protected $signature = 'sisad:importar-compras
        {archivo : Archivo JSON generado por sisad:exportar-compras}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Carga proveedores y pedidos exportados de SISAD';

    public function handle(SisadPurchasingImporter $importer): int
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

        if (($payload['source'] ?? null) !== 'sisad' || ($payload['type'] ?? null) !== 'compras'
            || ! is_array($payload['suppliers'] ?? null) || ! is_array($payload['orders'] ?? null)) {
            $this->error('El archivo no es una exportación de compras de SISAD.');

            return self::FAILURE;
        }

        $apply = (bool) $this->option('aplicar');

        try {
            $result = $importer->import($payload['suppliers'], $payload['orders'], $apply);
        } catch (\RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->table(
            ['', 'Nuevos', 'Actualizados', 'Sin cambios', 'Omitidos'],
            [
                ['Proveedores', ...array_values($result['suppliers'])],
                ['Pedidos', ...array_values($result['orders'])],
            ]
        );

        if ($result['unlinked_requisitions'] > 0) {
            $this->warn($result['unlinked_requisitions'].' pedidos citan una requisición que no está cargada (se importan sin ligar). '
                .'Corre antes sisad:importar-requisiciones con una exportación reciente.');
        }

        if ($result['missing_suppliers'] !== []) {
            $this->warn('RFC de pedidos que no están en el catálogo de SISAD (se crean como proveedor inactivo):');
            foreach ($result['missing_suppliers'] as $rfc => $count) {
                $this->warn("  - {$rfc} ({$count})");
            }
        }

        if ($result['unknown_states'] !== []) {
            $this->warn('Estados de pedido sin equivalencia (se cargaron como autorizados, no pagados):');
            foreach ($result['unknown_states'] as $state => $count) {
                $this->warn('  - '.($state === '' ? '(vacío)' : $state)." ({$count})");
            }
        }

        $apply
            ? $this->info('Cambios guardados.')
            : $this->comment('Simulación: no se guardó nada. Repite con --aplicar para cargar proveedores y pedidos.');

        return self::SUCCESS;
    }
}
