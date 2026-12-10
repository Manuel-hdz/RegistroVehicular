<?php

namespace App\Console\Commands;

use App\Models\FluidDispense;
use App\Models\Personnel;
use App\Models\Vehicle;
use App\Services\SystemAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carga el JSON de sisad:exportar-combustible. Cada despacho se busca por su clave de SISAD y se reemplaza, así que
 * se puede repetir. El equipo se liga por número económico y el RFC del responsable se cambia por su nombre de RH.
 */
class SisadImportFluids extends Command
{
    protected $signature = 'sisad:importar-combustible
        {archivo : JSON generado por sisad:exportar-combustible}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Importa los despachos de combustible y lubricantes de SISAD';

    public function handle(): int
    {
        $path = $this->argument('archivo');
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($data) || ($data['type'] ?? null) !== 'combustible') {
            $this->error('El archivo no existe o no es una exportación de combustible de SISAD.');

            return self::FAILURE;
        }

        $stats = ['nuevos' => 0, 'actualizados' => 0, 'sin_equipo' => 0];
        DB::beginTransaction();
        try {
            $vehicles = Vehicle::pluck('id', 'identifier')->mapWithKeys(fn ($id, $code) => [Str::upper(trim((string) $code)) => $id]);
            $names = Personnel::whereNotNull('rfc')->get(['rfc', 'first_name', 'last_name'])
                ->mapWithKeys(fn ($p) => [Str::upper(trim($p->rfc)) => trim($p->first_name.' '.$p->last_name)]);
            $existing = FluidDispense::whereNotNull('legacy_id')->pluck('id', 'legacy_id');
            foreach (array_chunk($data['dispenses'] ?? [], 500) as $chunk) {
                $rows = [];
                foreach ($chunk as $d) {
                    $code = Str::upper(trim((string) $d['equipo']));
                    $vehicleId = $vehicles->get($code);
                    $vehicleId ?: $stats['sin_equipo']++;
                    $existing->has($d['id']) ? $stats['actualizados']++ : $stats['nuevos']++;
                    $responsible = $d['responsable'] ?? ($d['rfc'] ? $names->get(Str::upper($d['rfc'])) : null);
                    $rows[] = [
                        'legacy_id' => $d['id'], 'vehicle_id' => $vehicleId, 'equipment_code' => Str::limit($code, 20, '') ?: null,
                        'product' => Str::limit(Str::upper($d['producto']), 60, ''), 'dispensed_on' => $d['fecha'],
                        'shift' => match (Str::upper((string) $d['turno'])) { 'PRIMERA' => 'TURNO DE PRIMERA', 'SEGUNDA' => 'TURNO DE SEGUNDA', 'TERCERA' => 'TURNO DE TERCERA', default => null },
                        'quantity' => round($d['litros'], 2), 'meter_reading' => $d['lectura'], 'unit_cost' => $d['costo_litro'],
                        'voucher' => Str::limit((string) $d['vale'], 30, '') ?: null, 'responsible' => Str::limit((string) $responsible, 120, '') ?: null,
                        'notes' => Str::limit((string) $d['notas'], 300, '') ?: null, 'created_at' => now(), 'updated_at' => now(),
                    ];
                }
                FluidDispense::upsert($rows, ['legacy_id'], ['vehicle_id', 'equipment_code', 'product', 'dispensed_on', 'shift', 'quantity', 'meter_reading',
                    'unit_cost', 'voucher', 'responsible', 'notes', 'updated_at']);
            }
            $this->option('aplicar') ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if ($this->option('aplicar')) {
            app(SystemAudit::class)->record('imported', 'Importación de despachos de combustible de SISAD: '.$stats['nuevos'].' nuevos, '
                .$stats['actualizados'].' actualizados.', ['subject_type' => 'fluid_dispenses']);
        }
        $this->table(['Nuevos', 'Actualizados', 'Sin equipo en el sistema'], [[$stats['nuevos'], $stats['actualizados'], $stats['sin_equipo']]]);
        $this->comment($this->option('aplicar') ? 'Listo.' : 'Simulación: no se guardó nada. Repite con --aplicar para cargar.');

        return self::SUCCESS;
    }
}
