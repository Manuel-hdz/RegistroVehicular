<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Corre en una PC de la red interna. Solo lee bd_mantenimiento de SISAD: equipos y órdenes de servicio externo con
 * sus actividades y materiales. Deja un JSON para sisad:importar-mantenimiento.
 */
class SisadExportMaintenance extends Command
{
    protected $signature = 'sisad:exportar-mantenimiento {--output= : Ruta del archivo JSON a generar}';

    protected $description = 'Exporta equipos y órdenes de servicio externo de SISAD a un archivo JSON';

    public function handle(): int
    {
        $db = DB::connection('sisad');

        $equipment = collect($db->select('SELECT * FROM bd_mantenimiento.equipos'))->map(fn ($row) => [
            'clave' => self::text($row->id_equipo), 'nombre' => self::text($row->nom_equipo), 'alta' => self::date($row->fecha_alta),
            'marca_modelo' => self::text($row->marca_modelo), 'modelo' => self::text($row->modelo), 'serie' => self::text($row->num_serie),
            'serie_olla' => self::text($row->num_serie_olla), 'placas' => self::text($row->placas), 'motor' => self::text($row->tipo_motor),
            'area' => self::text($row->area), 'familia' => self::text($row->familia), 'fabricacion' => self::date($row->fecha_fabrica),
            'asignado' => self::text($row->asignado), 'estado' => self::text($row->estado), 'proveedor' => self::text($row->proveedor),
            'descripcion' => self::text($row->descripcion), 'disponibilidad' => self::text($row->disponibilidad),
            'control_costos' => self::text($row->id_control_costos), 'metrica' => self::text($row->metrica),
        ])->filter(fn ($row) => $row['clave'])->values()->all();

        $activities = collect($db->select('SELECT * FROM bd_mantenimiento.actividades_realizadas'))
            ->groupBy('orden_servicios_externos_id_orden');
        $materials = collect($db->select('SELECT * FROM bd_mantenimiento.materiales_usados'))
            ->groupBy('orden_servicios_externos_id_orden');

        $orders = collect($db->select('SELECT * FROM bd_mantenimiento.orden_servicios_externos'))->map(fn ($row) => [
            'folio' => self::text($row->id_orden), 'fecha' => self::date($row->fecha_creacion), 'clasificacion' => self::text($row->clasificacion),
            'envio' => self::date($row->fecha_entrega), 'recepcion' => self::date($row->fecha_recepcion), 'proveedor' => self::text($row->nom_proveedor),
            'solicito' => self::text($row->solicito), 'autorizo' => self::text($row->autorizo), 'depto' => self::text($row->depto),
            'costo' => (float) $row->costo_total, 'moneda' => self::text($row->moneda), 'factura' => self::text($row->factura),
            'complementada' => strtoupper(trim((string) $row->complementada)) === 'SI',
            'actividades' => $activities->get($row->id_orden, collect())->sortBy('no_actividad')->map(fn ($a) => [
                'linea' => (int) $a->no_actividad, 'equipo' => self::text($a->equipo), 'sistema' => self::text($a->sistema),
                'aplicacion' => self::text($a->aplicacion), 'descripcion' => self::text($a->descripcion),
                'costo' => (float) $a->costo_actividad, 'hecha' => (string) $a->estado === '1',
            ])->values()->all(),
            'materiales' => $materials->get($row->id_orden, collect())->map(fn ($m) => ['descripcion' => self::text($m->descripcion), 'cantidad' => (float) $m->cantidad])
                ->filter(fn ($m) => $m['descripcion'])->values()->all(),
        ])->filter(fn ($row) => $row['folio'])->values()->all();

        $tasks = collect($db->select('SELECT ga.gama_id_gama, a.sistema, a.aplicacion, a.descripcion FROM bd_mantenimiento.gama_actividades ga
            JOIN bd_mantenimiento.actividades a ON a.id_actividad = ga.actividades_id_actividad ORDER BY ga.gama_id_gama, a.id_actividad'))->groupBy('gama_id_gama');
        $plans = collect($db->select('SELECT * FROM bd_mantenimiento.gama'))->map(fn ($row) => [
            'clave' => trim($row->id_gama), 'nombre' => self::text($row->nom_gama), 'descripcion' => self::text($row->descripcion),
            'area' => self::text($row->area_aplicacion), 'familia' => self::text($row->familia_aplicacion), 'ciclo' => (int) $row->ciclo_servicio,
            'tareas' => $tasks->get($row->id_gama, collect())->map(fn ($t) => ['sistema' => self::text($t->sistema), 'aplicacion' => self::text($t->aplicacion),
                'descripcion' => self::text($t->descripcion)])->filter(fn ($t) => $t['descripcion'])->values()->all(),
        ])->filter(fn ($row) => $row['clave'] !== '' && $row['familia'])->values()->all();

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'mantenimiento-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode(['source' => 'sisad', 'type' => 'mantenimiento', 'generated_at' => now()->toIso8601String(),
            'equipment' => $equipment, 'orders' => $orders, 'plans' => $plans], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));

        $this->info(count($equipment).' equipos, '.count($orders).' órdenes de servicio y '.count($plans).' gamas exportados a: '.$path);

        return self::SUCCESS;
    }

    private static function date(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' || str_starts_with($value, '0000') || $value < '1990-01-01' ? null : substr($value, 0, 10);
    }

    /** Vacío y los "no aplica" de SISAD (NA, N/A, N/D) se vuelven null. */
    private static function text(?string $value): ?string
    {
        $value = trim((string) $value);

        return in_array(strtoupper($value), ['', 'NA', 'N/A', 'N/D', 'ND', '-'], true) ? null : $value;
    }
}
