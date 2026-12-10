<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Corre en una PC de la red interna. Solo lee bd_seguridad de SISAD: recorridos con anomalías y accidentes con acciones. JSON para sisad:importar-seguridad. */
class SisadExportSafety extends Command
{
    protected $signature = 'sisad:exportar-seguridad {--output= : Ruta del archivo JSON a generar}';

    protected $description = 'Exporta recorridos de seguridad y accidentes de SISAD a un archivo JSON';

    public function handle(): int
    {
        $db = DB::connection('sisad');
        $rows = fn (string $sql) => array_map(fn ($r) => (array) $r, $db->select($sql));
        $data = [
            'source' => 'sisad', 'type' => 'seguridad', 'generated_at' => now()->toIso8601String(),
            'inspections' => $rows('SELECT id_recorrido AS id, fecha, responsable, observaciones FROM bd_seguridad.recorridos_seguridad'),
            'findings' => $rows('SELECT id_detalle_recorrido_seguridad AS id, recorridos_seguridad_id_recorrido AS recorrido, area, lugar, anomalia, correccion_anomalia AS correccion, fecha
                FROM bd_seguridad.detalle_recorridos_seguridad'),
            'incidents' => $rows('SELECT id_informe AS id, tipo_informe AS tipo, fecha_accidente AS fecha, hora_accidente AS hora, turno, area_acci AS area, lugar, nivel,
                equipos_id_equipos AS equipo, nom_accidentado AS nombre, puesto, act_mom_acci AS actividad, descripcion, tipo_lesion AS lesion, porque_paso,
                actos_inseguros, cond_inseguras, observaciones, nom_facilitador AS informo FROM bd_seguridad.accidentes_incidentes'),
            'actions' => $rows('SELECT accidentes_incidentes_id_informe AS informe, accion, fecha, responsable FROM bd_seguridad.acciones_pre_corr'),
        ];

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'seguridad-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
        $this->info(count($data['inspections']).' recorridos, '.count($data['findings']).' anomalías y '.count($data['incidents']).' informes exportados a: '.$path);

        return self::SUCCESS;
    }
}
