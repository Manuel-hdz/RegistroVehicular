<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Corre en una PC de la red interna. Solo lee bd_almacen de SISAD: catálogo de materiales con su
 * existencia y las entradas/salidas desde una fecha. Deja un JSON para sisad:importar-almacen.
 */
class SisadExportWarehouse extends Command
{
    protected $signature = 'sisad:exportar-almacen
        {--desde= : Fecha (AAAA-MM-DD) desde la que se exporta el historial. Por omisión, hace 2 años}
        {--output= : Ruta del archivo JSON a generar}';

    protected $description = 'Exporta el catálogo, existencias e historial del almacén de SISAD a un archivo JSON';

    public function handle(): int
    {
        $db = DB::connection('sisad');
        $since = $this->option('desde') ? Carbon::parse($this->option('desde'))->toDateString() : now()->subYears(2)->startOfYear()->toDateString();

        $materials = collect($db->select(
            'SELECT m.id_material, m.nom_material, m.existencia, m.nivel_minimo, m.nivel_maximo, m.costo_unidad, m.linea_articulo,
                    m.ubicacion, m.codigo_barras, m.moneda, m.estatus, m.aplicacion, m.fecha_alta,
                    IFNULL(c.descripcion, m.categoria) AS categoria, u.unidad_medida
             FROM bd_almacen.materiales m
             LEFT JOIN bd_almacen.categorias_mat c ON c.id_categoria = m.categoria
             LEFT JOIN bd_almacen.unidad_medida u ON u.materiales_id_material = m.id_material
             ORDER BY m.id_material'
        ))->map(fn ($row) => array_map(fn ($value) => is_string($value) ? self::text($value) : $value, (array) $row));

        $entries = collect($db->select(
            'SELECT e.id_entrada AS folio, e.fecha_entrada AS fecha, e.proveedor, e.no_factura, e.requisiciones_id_requisicion AS requisicion,
                    d.materiales_id_material AS material, d.nom_material, d.unidad_material AS unidad, d.cant_entrada AS cantidad,
                    d.costo_unidad, d.costo_total, d.tipo_moneda AS moneda
             FROM bd_almacen.entradas e JOIN bd_almacen.detalle_entradas d ON d.entradas_id_entrada = e.id_entrada
             WHERE e.fecha_entrada >= ? ORDER BY e.fecha_entrada, e.id_entrada', [$since]
        ));

        $exits = collect($db->select(
            'SELECT s.id_salida AS folio, s.fecha_salida AS fecha, s.solicitante, s.destino, s.depto_solicitante AS departamento, s.no_vale,
                    d.materiales_id_material AS material, d.nom_material, d.unidad_material AS unidad, d.cant_salida AS cantidad,
                    d.costo_unidad, d.costo_total, d.moneda, d.id_equipo_destino AS equipo
             FROM bd_almacen.salidas s JOIN bd_almacen.detalle_salidas d ON d.salidas_id_salida = s.id_salida
             WHERE s.fecha_salida >= ? ORDER BY s.fecha_salida, s.id_salida', [$since]
        ));

        $clean = fn ($rows) => $rows->map(fn ($row) => array_map(fn ($value) => is_string($value) ? self::text($value) : $value, (array) $row))->all();

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'almacen-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        file_put_contents($path, json_encode([
            'source' => 'sisad',
            'type' => 'almacen',
            'generated_at' => now()->toIso8601String(),
            'since' => $since,
            'materials' => $materials->all(),
            'entries' => $clean($entries),
            'exits' => $clean($exits),
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));

        $this->info($materials->count().' materiales, '.$entries->count().' partidas de entrada y '.$exits->count()
            .' partidas de salida (desde '.$since.') exportados a: '.$path);

        return self::SUCCESS;
    }

    private static function text(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
