<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Corre en una PC de la red interna. Solo lee bd_compras.evaluacion de SISAD y deja un JSON
 * para cargarlo en Compras → Proveedores → "Cargar evaluaciones exportadas de SISAD".
 */
class SisadExportSupplierEvaluations extends Command
{
    protected $signature = 'sisad:exportar-evaluaciones {--output= : Ruta del archivo JSON a generar}';

    protected $description = 'Exporta las evaluaciones de proveedores de SISAD a un archivo JSON';

    public function handle(): int
    {
        $rows = collect(DB::connection('sisad')->select('SELECT proveedores_rfc, periodo, tiempo_entrega, servicio_producto, cert_calidad_prod, comentarios, fecha_evaluacion FROM bd_compras.evaluacion ORDER BY fecha_evaluacion'))
            ->map(fn ($row) => [
                'rfc' => trim((string) $row->proveedores_rfc),
                'periodo' => trim((string) $row->periodo),
                'tiempo_entrega' => $row->tiempo_entrega,
                'servicio_producto' => $row->servicio_producto,
                'cert_calidad_prod' => $row->cert_calidad_prod,
                'comentarios' => trim((string) $row->comentarios),
                'fecha_evaluacion' => $row->fecha_evaluacion,
            ]);

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'evaluaciones-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        file_put_contents($path, json_encode([
            'source' => 'sisad',
            'type' => 'evaluaciones-proveedores',
            'generated_at' => now()->toIso8601String(),
            'evaluations' => $rows->all(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));

        $this->info($rows->count().' evaluaciones exportadas a: '.$path);

        return self::SUCCESS;
    }
}
