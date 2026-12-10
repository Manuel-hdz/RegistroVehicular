<?php

namespace App\Console\Commands;

use App\Models\LegacyMaintenanceLog;
use App\Models\Vehicle;
use App\Services\SystemAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carga el JSON de sisad:exportar-bitacora-mtto como historial de solo consulta. Cada registro se busca por su clave
 * de SISAD y se reemplaza, así que se puede repetir. El equipo se liga por su número económico. Sin --aplicar solo simula.
 */
class SisadImportMaintenanceLog extends Command
{
    protected $signature = 'sisad:importar-bitacora-mtto
        {archivo : JSON generado por sisad:exportar-bitacora-mtto}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Importa el historial de mantenimiento de SISAD a la ficha de cada equipo';

    public function handle(): int
    {
        $path = $this->argument('archivo');
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($data) || ($data['type'] ?? null) !== 'bitacora-mtto') {
            $this->error('El archivo no existe o no es una exportación de la bitácora de mantenimiento de SISAD.');

            return self::FAILURE;
        }

        $stats = ['nuevos' => 0, 'actualizados' => 0, 'sin_equipo' => 0];
        $missing = [];
        DB::beginTransaction();
        try {
            $vehicles = Vehicle::pluck('id', 'identifier')->mapWithKeys(fn ($id, $code) => [Str::upper(trim((string) $code)) => $id]);
            $existing = LegacyMaintenanceLog::pluck('id', 'legacy_id');
            foreach (array_chunk($data['logs'] ?? [], 500) as $chunk) {
                $rows = [];
                foreach ($chunk as $log) {
                    $code = Str::upper(trim((string) $log['equipo']));
                    $vehicleId = $vehicles->get($code);
                    if (! $vehicleId) {
                        $stats['sin_equipo']++;
                        $missing[$code] = true;
                    }
                    $existing->has($log['id']) ? $stats['actualizados']++ : $stats['nuevos']++;
                    $rows[] = [
                        'legacy_id' => $log['id'], 'vehicle_id' => $vehicleId, 'equipment_code' => Str::limit($code, 20, ''),
                        'type' => $log['tipo'] ? Str::lower($log['tipo']) : null, 'done_on' => $log['fecha'], 'shift' => Str::limit((string) $log['turno'], 30, '') ?: null,
                        'meter_reading' => $log['lectura'], 'duration' => Str::limit((string) $log['tiempo'], 10, '') ?: null, 'cost' => $log['costo'],
                        'invoice' => Str::limit((string) $log['factura'], 20, '') ?: null, 'work_order' => $log['orden'],
                        'mechanics' => Str::limit(implode(', ', $log['mecanicos']), 500, '') ?: null,
                        'activities' => json_encode($log['actividades'], JSON_UNESCAPED_UNICODE),
                        'notes' => Str::limit((string) $log['notas'], 500, '') ?: null,
                        'created_at' => now(), 'updated_at' => now(),
                    ];
                }
                LegacyMaintenanceLog::upsert($rows, ['legacy_id'], ['vehicle_id', 'equipment_code', 'type', 'done_on', 'shift', 'meter_reading', 'duration',
                    'cost', 'invoice', 'work_order', 'mechanics', 'activities', 'notes', 'updated_at']);
            }
            $this->option('aplicar') ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if ($this->option('aplicar')) {
            app(SystemAudit::class)->record('imported', 'Importación del historial de mantenimiento de SISAD: '.$stats['nuevos'].' nuevos, '
                .$stats['actualizados'].' actualizados.', ['subject_type' => 'legacy_maintenance_logs']);
        }

        $this->table(['Nuevos', 'Actualizados', 'Sin equipo en el sistema'], [[$stats['nuevos'], $stats['actualizados'], $stats['sin_equipo']]]);
        if ($missing) {
            $this->warn('Equipos de SISAD que no existen aquí (se guardan con su clave): '.implode(', ', array_slice(array_keys($missing), 0, 40))
                .(count($missing) > 40 ? '…' : ''));
        }
        $this->comment($this->option('aplicar') ? 'Listo.' : 'Simulación: no se guardó nada. Repite con --aplicar para cargar.');

        return self::SUCCESS;
    }
}
