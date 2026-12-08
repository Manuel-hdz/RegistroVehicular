<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Corre en una PC de la red interna. Solo lee: requisiciones abiertas de cualquier fecha
 * y todas las de los últimos años, de cada base de SISAD que tenga tabla "requisiciones".
 * Deja un JSON para cargarlo en Hostinger con sisad:importar-requisiciones.
 */
class SisadExportRequisitions extends Command
{
    protected $signature = 'sisad:exportar-requisiciones
        {--output= : Ruta del archivo JSON a generar}
        {--anios= : Años de historial (por omisión config sisad.requisitions.history_years)}';

    protected $description = 'Exporta las requisiciones de SISAD (abiertas + historial reciente) a un archivo JSON';

    public function handle(): int
    {
        $db = DB::connection('sisad');
        $years = (int) ($this->option('anios') ?: config('sisad.requisitions.history_years', 2));
        $since = now()->subYears($years)->toDateString();
        $closed = config('sisad.requisitions.closed_states', []);

        $databases = collect($db->select(
            "SELECT DISTINCT table_schema AS s FROM information_schema.tables WHERE table_name = 'requisiciones' AND table_schema LIKE 'bd\\_%' ORDER BY table_schema"
        ))->pluck('s');

        $records = [];
        foreach ($databases as $database) {
            $hasItems = (bool) $db->selectOne(
                "SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_schema = ? AND table_name = 'detalle_requisicion'",
                [$database]
            )->n;

            $requisitions = collect($db->select("SELECT * FROM `{$database}`.requisiciones WHERE fecha_req >= ?", [$since]))
                ->merge(collect($db->select("SELECT * FROM `{$database}`.requisiciones WHERE fecha_req < ?", [$since]))
                    ->reject(fn ($row) => in_array(self::normalize($row->estado ?? ''), $closed, true)))
                ->keyBy(fn ($row) => trim((string) $row->id_requisicion));

            $items = collect();
            if ($hasItems) {
                foreach ($requisitions->keys()->chunk(500) as $chunk) {
                    $placeholders = implode(',', array_fill(0, $chunk->count(), '?'));
                    $items = $items->merge($db->select(
                        "SELECT * FROM `{$database}`.detalle_requisicion WHERE requisiciones_id_requisicion IN ({$placeholders})",
                        $chunk->values()->all()
                    ));
                }
            }
            $items = $items->groupBy(fn ($row) => trim((string) $row->requisiciones_id_requisicion));

            foreach ($requisitions as $folio => $row) {
                $records[] = [
                    'base' => $database,
                    'folio' => $folio,
                    'area_solicitante' => self::text($row->area_solicitante ?? null),
                    'fecha_req' => $row->fecha_req ?? null,
                    'justificacion_tec' => self::text($row->justificacion_tec ?? null),
                    'elaborador_req' => self::text($row->elaborador_req ?? null),
                    'solicitante_req' => self::text($row->solicitante_req ?? null),
                    'estado' => self::text($row->estado ?? null),
                    'comentario_compras' => self::text($row->comentario_compras ?? null),
                    'prioridad' => self::text($row->prioridad ?? null),
                    'observaciones' => self::text($row->observaciones ?? null),
                    'comentario_aut' => self::text($row->comentario_aut ?? null),
                    'autorizada' => $row->autorizada ?? null,
                    'partidas' => ($items[$folio] ?? collect())->map(fn ($item) => [
                        'partida' => $item->partida ?? null,
                        'cant_req' => $item->cant_req ?? null,
                        'unidad_medida' => self::text($item->unidad_medida ?? null),
                        'descripcion' => self::text($item->descripcion ?? null),
                        'aplicacion' => self::text($item->aplicacion ?? null),
                        'id_control_costos' => self::text($item->id_control_costos ?? null),
                        'id_cuentas' => self::text($item->id_cuentas ?? null),
                        'id_subcuentas' => self::text($item->id_subcuentas ?? null),
                        'estado' => $item->estado ?? null,
                        'material' => self::text($item->materiales_id_material ?? null),
                        'precio_unit' => $item->precio_unit ?? null,
                        'tipo_moneda' => self::text($item->tipo_moneda ?? null),
                        'cant_entrega' => $item->cant_entrega ?? null,
                        'comentarios' => self::text($item->comentarios ?? null),
                        'fecha_estado' => $item->fecha_estado ?? null,
                        'id_equipo' => self::text($item->id_equipo ?? null),
                    ])->values()->all(),
                ];
            }

            $this->line(str_pad($database, 22).': '.$requisitions->count().' requisiciones');
        }

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'requisiciones-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        file_put_contents($path, json_encode([
            'source' => 'sisad',
            'type' => 'requisiciones',
            'generated_at' => now()->toIso8601String(),
            'since' => $since,
            'requisitions' => $records,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));

        $this->info(count($records).' requisiciones exportadas a: '.$path);

        return self::SUCCESS;
    }

    public static function normalize(?string $value): string
    {
        return Str::upper(trim(Str::ascii((string) $value)));
    }

    private static function text(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
