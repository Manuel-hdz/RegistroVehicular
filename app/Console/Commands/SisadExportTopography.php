<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Corre en una PC de la red interna. Solo lee bd_topografia: estimaciones quincenales con su obra. JSON para sisad:importar-topografia. */
class SisadExportTopography extends Command
{
    protected $signature = 'sisad:exportar-topografia {--output= : Ruta del archivo JSON a generar}';

    protected $description = 'Exporta el histórico de estimaciones de Topografía de SISAD a un archivo JSON';

    public function handle(): int
    {
        $rows = array_map(fn ($r) => (array) $r, DB::connection('sisad')->select('SELECT e.id_estimacion AS id, e.fecha_registro AS fecha, e.no_quincena AS quincena,
            e.cantidad, e.t_cambio, e.total_mn, e.total_usd, e.importe, o.nombre_obra AS obra, o.tipo_obra, o.categoria, o.seccion, o.unidad
            FROM bd_topografia.estimaciones e LEFT JOIN bd_topografia.obras o ON o.id_obra = e.obras_id_obra'));

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'topografia-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode(['source' => 'sisad', 'type' => 'topografia', 'generated_at' => now()->toIso8601String(), 'estimates' => $rows],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
        $this->info(count($rows).' estimaciones exportadas a: '.$path);

        return self::SUCCESS;
    }
}
