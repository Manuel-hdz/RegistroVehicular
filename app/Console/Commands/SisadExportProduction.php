<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Corre en una PC de la red interna. Solo lee bd_produccion de SISAD: bitácora diaria, presupuesto y colados. JSON para sisad:importar-produccion. */
class SisadExportProduction extends Command
{
    protected $signature = 'sisad:exportar-produccion {--output= : Ruta del archivo JSON a generar}';

    protected $description = 'Exporta la producción diaria, presupuesto y colados de SISAD a un archivo JSON';

    public function handle(): int
    {
        $db = DB::connection('sisad');
        $rows = fn (string $sql) => array_map(fn ($r) => (array) $r, $db->select($sql));
        $destination = 'LEFT JOIN bd_produccion.catalogo_destino c ON c.id_destino = t.catalogo_destino_id_destino';
        $data = [
            'source' => 'sisad', 'type' => 'produccion', 'generated_at' => now()->toIso8601String(),
            'logs' => $rows("SELECT t.catalogo_destino_id_destino AS destino_id, c.destino, t.bitacora_produccion_fecha AS fecha, t.no_concepto AS concepto,
                t.vol_producido AS volumen, t.observaciones FROM bd_produccion.datos_bitacora t $destination"),
            'budgets' => $rows("SELECT t.id_presupuesto AS id, c.destino, t.fecha_inicio AS inicio, t.fecha_fin AS fin, t.vol_ppto_mes AS volumen
                FROM bd_produccion.presupuesto t $destination"),
            'pours' => $rows('SELECT bitacora_produccion_fecha AS fecha, no_concepto AS concepto, cliente, colado, tipo_colado AS tipo, volumen, no_remision AS remision,
                factura, pagado, costo, observaciones FROM bd_produccion.detalle_colados'),
        ];

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'produccion-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
        $this->info(count($data['logs']).' registros diarios, '.count($data['budgets']).' presupuestos y '.count($data['pours']).' colados exportados a: '.$path);

        return self::SUCCESS;
    }
}
