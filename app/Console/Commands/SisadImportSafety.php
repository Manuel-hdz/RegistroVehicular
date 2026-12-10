<?php

namespace App\Console\Commands;

use App\Models\SafetyFinding;
use App\Models\SafetyIncident;
use App\Models\SafetyInspection;
use App\Models\Vehicle;
use App\Services\SystemAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carga el JSON de sisad:exportar-seguridad. Recorridos e informes se buscan por su folio de SISAD y las anomalías por su clave,
 * así que se puede repetir. Las anomalías y acciones de SISAD (2012-2015) se cargan como ya atendidas.
 */
class SisadImportSafety extends Command
{
    protected $signature = 'sisad:importar-seguridad
        {archivo : JSON generado por sisad:exportar-seguridad}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Importa recorridos de seguridad y accidentes de SISAD';

    public function handle(): int
    {
        $path = $this->argument('archivo');
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($data) || ($data['type'] ?? null) !== 'seguridad') {
            $this->error('El archivo no existe o no es una exportación de seguridad de SISAD.');

            return self::FAILURE;
        }

        $text = fn ($v, int $max = 0) => in_array($v = trim(preg_replace('/\s+/', ' ', (string) $v)), ['', 'N/A', 'NA'], true) ? null : ($max ? Str::limit($v, $max, '') : $v);
        $date = fn ($v) => ($v = substr(trim((string) $v), 0, 10)) && $v > '1990-01-01' ? $v : null;
        $stats = ['recorridos' => 0, 'anomalias' => 0, 'informes' => 0, 'acciones' => 0];

        DB::beginTransaction();
        try {
            $inspections = [];
            foreach ($data['inspections'] as $r) {
                $inspections[trim($r['id'])] = SafetyInspection::updateOrCreate(['folio' => trim($r['id'])], [
                    'inspected_on' => $date($r['fecha']) ?? '2000-01-01', 'responsible' => $text($r['responsable'], 120) ?? 'SIN NOMBRE', 'notes' => $text($r['observaciones'], 500),
                ]);
                $stats['recorridos']++;
            }
            foreach ($data['findings'] as $f) {
                $inspection = $inspections[trim($f['recorrido'])] ?? null;
                if (! $inspection || ! $finding = $text($f['anomalia'])) {
                    continue;
                }
                SafetyFinding::updateOrCreate(['legacy_id' => (int) $f['id']], [
                    'safety_inspection_id' => $inspection->id, 'area' => $text($f['area'], 80), 'place' => $text($f['lugar'], 80), 'finding' => $finding,
                    'correction' => $text($f['correccion']), 'closed_on' => $date($f['fecha']) ?? $inspection->inspected_on,
                ]);
                $stats['anomalias']++;
            }

            $vehicles = Vehicle::pluck('id', 'identifier')->mapWithKeys(fn ($id, $code) => [Str::upper(trim((string) $code)) => $id]);
            $actions = collect($data['actions'])->groupBy(fn ($a) => trim($a['informe']));
            foreach ($data['incidents'] as $i) {
                $causes = collect(['Por qué pasó' => $i['porque_paso'], 'Actos inseguros' => $i['actos_inseguros'], 'Condiciones inseguras' => $i['cond_inseguras']])
                    ->map(fn ($v) => $text($v))->filter()->map(fn ($v, $k) => $k.': '.$v)->implode("\n");
                $incident = SafetyIncident::updateOrCreate(['folio' => trim($i['id'])], [
                    'type' => Str::lower((string) $i['tipo']) === 'incidente' ? 'incidente' : 'accidente',
                    'occurred_at' => ($date($i['fecha']) ?? '2000-01-01').' '.(preg_match('/^\d{2}:\d{2}/', (string) $i['hora']) ? substr($i['hora'], 0, 5) : '00:00'),
                    'shift' => match (Str::upper((string) $i['turno'])) { 'PRIMERA' => 'TURNO DE PRIMERA', 'SEGUNDA' => 'TURNO DE SEGUNDA', 'TERCERA' => 'TURNO DE TERCERA', default => null },
                    'area' => $text($i['area'], 80), 'place' => $text(trim($i['lugar'].' '.($i['nivel'] ? 'NIVEL '.$i['nivel'] : '')), 120),
                    'vehicle_id' => $vehicles->get(Str::upper(trim((string) $i['equipo']))), 'injured_name' => $text($i['nombre'], 120),
                    'injured_position' => $text($i['puesto'], 120), 'activity' => $text($i['actividad'], 300), 'description' => $text($i['descripcion']) ?? 'Sin descripción',
                    'injury' => $text($i['lesion']), 'causes' => $causes ?: null, 'notes' => $text($i['observaciones']), 'reported_by' => $text($i['informo'], 120),
                ]);
                $incident->actions()->delete();
                foreach ($actions->get(trim($i['id']), []) as $a) {
                    if ($action = $text($a['accion'], 500)) {
                        $incident->actions()->create(['action' => $action, 'responsible' => $text($a['responsable'], 120), 'due_on' => $date($a['fecha']), 'done_on' => $date($a['fecha'])]);
                        $stats['acciones']++;
                    }
                }
                $stats['informes']++;
            }
            $this->option('aplicar') ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if ($this->option('aplicar')) {
            app(SystemAudit::class)->record('imported', 'Importación de seguridad de SISAD: '.$stats['recorridos'].' recorridos, '.$stats['informes'].' informes.',
                ['subject_type' => 'safety_inspections']);
        }
        $this->table(['Recorridos', 'Anomalías', 'Informes', 'Acciones'], [$stats]);
        $this->comment($this->option('aplicar') ? 'Listo.' : 'Simulación: no se guardó nada. Repite con --aplicar para cargar.');

        return self::SUCCESS;
    }
}
