<?php

namespace App\Console\Commands;

use App\Models\Supplier;
use Illuminate\Console\Command;

/**
 * Corre en Hostinger por SSH. Carga banco y cuenta/CLABE de un JSON [{rfc, bank, account_number, clabe}].
 * Solo llena proveedores que aún no tienen banco: lo capturado en el sistema no se pisa.
 */
class ImportSupplierBanks extends Command
{
    protected $signature = 'proveedores:importar-bancos
        {archivo : Archivo JSON con rfc, bank, account_number y clabe}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Carga los datos bancarios de proveedores existentes';

    public function handle(): int
    {
        $path = $this->argument('archivo');
        $rows = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($rows)) {
            $this->error('No se encontró el archivo o no es un JSON válido: '.$path);

            return self::FAILURE;
        }

        $apply = (bool) $this->option('aplicar');
        $summary = Supplier::importBanks($rows, $apply);

        $this->table(['Resultado', 'Proveedores'], collect($summary)->map(fn ($count, $label) => [$label, $count])->values()->all());
        $apply
            ? $this->info('Datos bancarios guardados.')
            : $this->comment('Simulación: no se guardó nada. Repite con --aplicar para guardar.');

        return self::SUCCESS;
    }
}
