<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Corre en una PC de la red interna. Solo lee la caja chica de SISAD (bd_compras.caja_chica y
 * detalle_caja_chica) y deja un JSON para cargarlo con sisad:importar-caja-chica.
 */
class SisadExportPettyCash extends Command
{
    protected $signature = 'sisad:exportar-caja-chica {--output= : Ruta del archivo JSON a generar}';

    protected $description = 'Exporta los fondos y movimientos de caja chica de SISAD a un archivo JSON';

    public function handle(): int
    {
        $db = DB::connection('sisad');

        $budgets = collect($db->select('SELECT id_caja_chica, presupuesto FROM bd_compras.caja_chica'))
            ->mapWithKeys(fn ($row) => [trim((string) $row->id_caja_chica) => $row->presupuesto]);

        $movements = collect($db->select('SELECT * FROM bd_compras.detalle_caja_chica ORDER BY caja_chica_id_caja_chica, movimiento'))
            ->map(fn ($row) => [
                'caja' => trim((string) $row->caja_chica_id_caja_chica),
                'movimiento' => $row->movimiento,
                'fecha' => $row->fecha,
                'factura' => self::text($row->factura ?? null),
                'responsable' => self::text($row->responsable ?? null),
                'descripcion' => self::text($row->descripcion ?? null),
                'cant_entregada' => $row->cant_entregada,
                'diferencia' => $row->diferencia,
                'total_gastos' => $row->total_gastos,
                'estado' => $row->estado,
                'departamento' => self::text($row->departamento ?? null),
            ]);

        $funds = $movements->pluck('caja')->merge($budgets->keys())->unique()->sort()->values()
            ->map(fn ($code) => ['caja' => $code, 'presupuesto' => $budgets[$code] ?? null])->all();

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'caja-chica-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        file_put_contents($path, json_encode([
            'source' => 'sisad',
            'type' => 'caja-chica',
            'generated_at' => now()->toIso8601String(),
            'funds' => $funds,
            'movements' => $movements->all(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));

        $this->info(count($funds).' fondos y '.$movements->count().' movimientos exportados a: '.$path);

        return self::SUCCESS;
    }

    private static function text(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
