<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Corre en una PC de la red interna. Solo lee bd_mantenimiento de SISAD: la bitácora de mantenimiento (bitacora_mtto)
 * con sus actividades correctivas, mecánicos y la orden de trabajo ligada. Deja un JSON para sisad:importar-bitacora-mtto.
 */
class SisadExportMaintenanceLog extends Command
{
    protected $signature = 'sisad:exportar-bitacora-mtto {--output= : Ruta del archivo JSON a generar}';

    protected $description = 'Exporta el historial de mantenimiento (bitácora y órdenes de trabajo) de SISAD a un archivo JSON';

    public function handle(): int
    {
        $db = DB::connection('sisad');
        $activities = collect($db->select('SELECT * FROM bd_mantenimiento.actividades_correctivas'))->groupBy('bitacora_mtto_id_bitacora');
        $mechanics = collect($db->select('SELECT * FROM bd_mantenimiento.mecanicos'))->groupBy('bitacora_mtto_id_bitacora');
        $orders = collect($db->select('SELECT * FROM bd_mantenimiento.orden_trabajo'))->keyBy(fn ($o) => trim($o->id_orden_trabajo));

        $logs = collect($db->select('SELECT * FROM bd_mantenimiento.bitacora_mtto'))->map(function ($row) use ($activities, $mechanics, $orders) {
            $order = $orders->get(trim((string) $row->orden_trabajo_id_orden_trabajo));
            $meter = (float) $row->horometro > 0 ? (float) $row->horometro : ((float) $row->odometro > 0 ? (float) $row->odometro : null);

            return [
                'id' => trim((string) $row->id_bitacora),
                'equipo' => self::text($row->equipos_id_equipo),
                'tipo' => self::text($row->tipo_mtto),
                'fecha' => self::date($row->fecha_mtto),
                'turno' => self::text($row->turno),
                'lectura' => $meter,
                'tiempo' => self::text($row->tiempo_total),
                'costo' => (float) $row->costo_mtto ?: null,
                'factura' => self::text($row->num_factura),
                'orden' => $order ? trim($order->id_orden_trabajo) : null,
                'mecanicos' => $mechanics->get($row->id_bitacora, collect())->map(fn ($m) => self::text($m->nom_mecanico))->filter()->unique()->values()->all(),
                'actividades' => $activities->get($row->id_bitacora, collect())
                    ->map(fn ($a) => ['sistema' => self::text($a->sistema), 'aplicacion' => self::text($a->aplicacion), 'descripcion' => self::text($a->descripcion)])
                    ->filter(fn ($a) => $a['descripcion'])->unique()->values()->all(),
                'notas' => collect([self::text($row->comentarios), $order ? self::text($order->comentarios) : null])->filter()->unique()->implode(' · ') ?: null,
            ];
        })->filter(fn ($row) => $row['id'] !== '' && $row['equipo'])->values()->all();

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'bitacora-mtto-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode(['source' => 'sisad', 'type' => 'bitacora-mtto', 'generated_at' => now()->toIso8601String(), 'logs' => $logs],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));

        $this->info(count($logs).' registros de bitácora exportados a: '.$path);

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

        return in_array(strtoupper($value), ['', 'NA', 'N/A', 'N/D', 'ND', '-', 'NO APLICA'], true) ? null : $value;
    }
}
