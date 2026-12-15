<?php

namespace App\Console\Commands;

use App\Models\Supplier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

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
        $suppliers = Supplier::query()->get()->keyBy(fn (Supplier $supplier) => SisadExportPurchasing::key($supplier->rfc));
        $summary = ['cargado' => 0, 'ya tenía banco' => 0, 'no existe' => 0, 'dato inválido' => 0];

        $run = function () use ($rows, $suppliers, $apply, &$summary) {
            foreach ($rows as $row) {
                $supplier = $suppliers->get(SisadExportPurchasing::key($row['rfc'] ?? ''));
                $bank = $row['bank'] ?? null;
                $isBbva = $bank === Supplier::BBVA;
                $valid = in_array($bank, Supplier::BANKS, true) && ($isBbva
                    ? preg_match('/^\d{10}$/', (string) ($row['account_number'] ?? ''))
                    : Supplier::validClabe((string) ($row['clabe'] ?? '')));

                $key = ! $supplier ? 'no existe' : (! $valid ? 'dato inválido' : (filled($supplier->bank) ? 'ya tenía banco' : 'cargado'));
                $summary[$key]++;
                if ($key === 'cargado' && $apply) {
                    $supplier->update([
                        'bank' => $bank,
                        'account_number' => $isBbva ? $row['account_number'] : null,
                        'clabe' => $isBbva ? null : $row['clabe'],
                    ]);
                }
            }
        };
        $apply ? DB::transaction($run) : $run();

        $this->table(['Resultado', 'Proveedores'], collect($summary)->map(fn ($count, $label) => [$label, $count])->values()->all());
        $apply
            ? $this->info('Datos bancarios guardados.')
            : $this->comment('Simulación: no se guardó nada. Repite con --aplicar para guardar.');

        return self::SUCCESS;
    }
}
