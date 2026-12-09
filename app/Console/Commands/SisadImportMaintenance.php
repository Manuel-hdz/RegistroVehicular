<?php

namespace App\Console\Commands;

use App\Models\CostCenter;
use App\Models\MaintenancePlan;
use App\Models\ServiceOrder;
use App\Models\Supplier;
use App\Models\Vehicle;
use App\Services\SystemAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carga el JSON de sisad:exportar-mantenimiento. Los equipos se buscan por su número económico (identificador)
 * y se actualizan con lo de SISAD; las órdenes de servicio se buscan por folio y se reemplazan sus actividades.
 * Una orden capturada aquí con el mismo folio no se toca. Sin --aplicar solo es una simulación.
 */
class SisadImportMaintenance extends Command
{
    protected $signature = 'sisad:importar-mantenimiento
        {archivo : JSON generado por sisad:exportar-mantenimiento}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Importa equipos y órdenes de servicio externo de SISAD';

    public function handle(): int
    {
        $path = $this->argument('archivo');
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($data) || ($data['type'] ?? null) !== 'mantenimiento') {
            $this->error('El archivo no existe o no es una exportación de mantenimiento de SISAD.');

            return self::FAILURE;
        }

        $config = config('sisad.maintenance');
        $stats = ['equipos_nuevos' => 0, 'equipos_actualizados' => 0, 'ordenes_nuevas' => 0, 'ordenes_actualizadas' => 0, 'actividades' => 0,
            'sin_equipo' => 0, 'gamas' => 0];
        $warnings = [];

        $run = function () use ($data, $config, &$stats, &$warnings) {
            $costCenters = CostCenter::pluck('id', 'code');
            $vehicles = Vehicle::all()->keyBy(fn ($vehicle) => Str::upper(trim((string) $vehicle->identifier)));

            foreach ($data['equipment'] as $row) {
                $key = Str::upper($row['clave']);
                $vehicle = $vehicles->get($key) ?? new Vehicle(['identifier' => $row['clave']]);
                $isNew = ! $vehicle->exists;
                $plate = $row['placas'] ? Str::upper(Str::limit($row['placas'], 50, '')) : null;
                if ($plate && Vehicle::where('plate', $plate)->whereKeyNot($vehicle->id)->exists()) {
                    $warnings[] = $row['clave'].': la placa '.$plate.' ya es de otro equipo; se deja sin placa.';
                    $plate = null;
                }
                $active = Str::upper((string) $row['estado']) !== 'BAJA';
                $vehicle->fill(array_filter([
                    'unit_name' => $row['nombre'] ? Str::limit($row['nombre'], 150, '') : null,
                    'registration_date' => $row['alta'],
                    'make_model' => $row['marca_modelo'] ? Str::limit($row['marca_modelo'], 150, '') : null,
                    'model' => $row['modelo'] ? Str::limit($row['modelo'], 100, '') : null,
                    'plate' => $plate,
                    'serial_number' => $row['serie'] ? Str::limit($row['serie'], 120, '') : null,
                    'additional_serial_number' => $row['serie_olla'] ? Str::limit($row['serie_olla'], 120, '') : null,
                    'engine_type' => $row['motor'] ? Str::limit($row['motor'], 120, '') : null,
                    'area' => $row['area'] ? Str::limit($row['area'], 120, '') : null,
                    'family' => $row['familia'] ? Str::limit($row['familia'], 120, '') : null,
                    'manufacture_date' => $row['fabricacion'],
                    'assigned_personnel' => $row['asignado'] ? Str::limit(preg_replace('/\s+/', ' ', $row['asignado']), 150, '') : null,
                    'supplier' => $row['proveedor'] ? Str::limit($row['proveedor'], 150, '') : null,
                    'description' => $row['descripcion'],
                    'cost_center_id' => $costCenters[$config['cost_centers'][$row['control_costos']] ?? ''] ?? null,
                ], fn ($value) => $value !== null && $value !== ''));
                $vehicle->equipment_status = $active ? 'ACTIVO' : 'BAJA';
                $vehicle->active = $active;
                if (! $vehicle->meter_type && ($row['metrica'] ?? null)) {
                    $vehicle->meter_type = Str::upper($row['metrica']) === 'ODOMETRO' ? 'km' : 'horas';
                }
                if ($isNew) {
                    $vehicle->availability = Str::upper((string) $row['disponibilidad']) === 'INACTIVO' ? 'unavailable' : 'available';
                }
                $dirty = $vehicle->isDirty();
                $vehicle->save();
                $vehicles->put($key, $vehicle);
                $stats[$isNew ? 'equipos_nuevos' : 'equipos_actualizados'] += ($isNew || $dirty) ? 1 : 0;
            }

            $suppliers = Supplier::pluck('id', 'business_name')->mapWithKeys(fn ($id, $name) => [self::key($name) => $id]);
            $taken = ServiceOrder::where(fn ($q) => $q->whereNull('legacy_source')->orWhere('legacy_source', '!=', $config['source']))->pluck('folio')->flip();

            foreach ($data['orders'] as $row) {
                if (! $row['fecha']) {
                    $warnings[] = $row['folio'].': sin fecha, no se importa.';

                    continue;
                }
                if ($taken->has($row['folio'])) {
                    $warnings[] = $row['folio'].': ya existe una orden capturada aquí con ese folio; no se toca.';

                    continue;
                }
                $department = $config['departments'][Str::lower((string) $row['depto'])] ?? null;
                if (! $department) {
                    $warnings[] = $row['folio'].': departamento "'.$row['depto'].'" desconocido, queda en Producción.';
                }
                $order = ServiceOrder::firstOrNew(['folio' => $row['folio']]);
                $isNew = ! $order->exists;
                $order->fill([
                    'classification' => $config['classifications'][Str::lower(Str::ascii((string) $row['clasificacion']))] ?? 'servicios',
                    'department' => $department ?? 'produccion',
                    'created_on' => $row['fecha'],
                    'sent_on' => $row['envio'],
                    'received_on' => $row['recepcion'],
                    'supplier_id' => $suppliers[self::key((string) $row['proveedor'])] ?? null,
                    'supplier_name' => Str::limit($row['proveedor'] ?: 'Sin proveedor', 200, ''),
                    'requested_by' => $row['solicito'] ? Str::limit($row['solicito'], 120, '') : null,
                    'authorized_by' => $row['autorizo'] ? Str::limit($row['autorizo'], 120, '') : null,
                    'total_cost' => max(0, $row['costo']),
                    'currency' => $config['currencies'][Str::upper((string) $row['moneda'])] ?? 'MXN',
                    'invoice' => $row['factura'] ? Str::limit($row['factura'], 60, '') : null,
                    'completed' => $row['complementada'],
                    'legacy_source' => $config['source'],
                ]);
                $changed = $order->isDirty();
                $order->save();

                $order->activities()->delete();
                foreach ($row['actividades'] as $index => $activity) {
                    $vehicle = $activity['equipo'] ? $vehicles->get(Str::upper($activity['equipo'])) : null;
                    $stats['sin_equipo'] += $vehicle ? 0 : 1;
                    $order->activities()->create([
                        'line' => $activity['linea'] ?: $index + 1,
                        'vehicle_id' => $vehicle?->id,
                        'equipment_code' => $activity['equipo'] ? Str::limit($activity['equipo'], 100, '') : null,
                        'system' => $activity['sistema'] ? Str::limit(trim($activity['sistema']), 120, '') : null,
                        'application' => $activity['aplicacion'] ? Str::limit(trim($activity['aplicacion']), 120, '') : null,
                        'description' => $activity['descripcion'] ?: 'Sin descripción',
                        'cost' => max(0, $activity['costo']),
                        'done' => $activity['hecha'],
                    ]);
                    $stats['actividades']++;
                }
                $order->materials()->delete();
                foreach ($row['materiales'] as $material) {
                    $order->materials()->create(['description' => Str::limit($material['descripcion'], 250, ''), 'quantity' => $material['cantidad'] > 0 ? $material['cantidad'] : 1]);
                }
                $stats[$isNew ? 'ordenes_nuevas' : 'ordenes_actualizadas'] += ($isNew || $changed) ? 1 : 0;
            }

            // Gamas: solo las que no existen, para no pisar lo que ya se haya ajustado aquí.
            $existing = MaintenancePlan::pluck('code')->map(fn ($code) => Str::upper($code))->flip();
            // Una gama sin tareas sigue activa para que cuente en la rotación, salvo que otra del mismo paso sí tenga tareas.
            $slot = fn ($row) => Str::upper(trim((string) $row['familia'])).'|'.Str::upper(trim((string) $row['area'])).'|'.self::step($row);
            $withTasks = collect($data['plans'] ?? [])->filter(fn ($row) => $row['tareas'] !== [])->map($slot)->flip();
            foreach ($data['plans'] ?? [] as $row) {
                $code = Str::limit(trim($row['clave']), 20, '');
                if ($existing->has(Str::upper($code))) {
                    continue;
                }
                $plan = MaintenancePlan::create([
                    'code' => $code,
                    'name' => Str::limit($row['nombre'] ?: $code, 150, ''),
                    'description' => $row['descripcion'],
                    'area' => $row['area'] ? Str::limit(trim($row['area']), 60, '') : null,
                    'family' => Str::limit(trim($row['familia']), 120, ''),
                    'step' => self::step($row),
                    'active' => $row['tareas'] !== [] || ! $withTasks->has($slot($row)),
                ]);
                foreach ($row['tareas'] as $index => $task) {
                    $plan->tasks()->create(['line' => $index + 1, 'system' => $task['sistema'] ? Str::limit($task['sistema'], 120, '') : null,
                        'application' => $task['aplicacion'] ? Str::limit($task['aplicacion'], 120, '') : null, 'description' => $task['descripcion']]);
                }
                $existing->put(Str::upper($code), true);
                $stats['gamas']++;
            }
        };

        DB::beginTransaction();
        try {
            $run();
            $this->option('aplicar') ? DB::commit() : DB::rollBack();
        } catch (\Throwable $exception) {
            DB::rollBack();
            throw $exception;
        }

        if ($this->option('aplicar')) {
            app(SystemAudit::class)->record('imported', 'Importación de mantenimiento de SISAD: '.$stats['equipos_nuevos'].' equipos nuevos, '
                .$stats['ordenes_nuevas'].' órdenes de servicio nuevas.', ['subject_type' => 'service_orders']);
        }

        $this->table(['Concepto', 'Cantidad'], [
            ['Equipos nuevos', $stats['equipos_nuevos']],
            ['Equipos actualizados', $stats['equipos_actualizados']],
            ['Órdenes de servicio nuevas', $stats['ordenes_nuevas']],
            ['Órdenes de servicio actualizadas', $stats['ordenes_actualizadas']],
            ['Actividades cargadas', $stats['actividades']],
            ['Actividades sin equipo registrado', $stats['sin_equipo']],
            ['Gamas nuevas', $stats['gamas']],
        ]);
        foreach (array_slice($warnings, 0, 30) as $warning) {
            $this->warn($warning);
        }
        if (count($warnings) > 30) {
            $this->warn('… y '.(count($warnings) - 30).' avisos más.');
        }
        $this->comment($this->option('aplicar') ? 'Listo.' : 'Simulación: no se guardó nada. Repite con --aplicar para cargar.');

        return self::SUCCESS;
    }

    /** "A las N": el número del nombre de la gama (GAMA 500 ALPHA → 500); en SISAD el ciclo casi siempre dice 250. */
    private static function step(array $row): int
    {
        preg_match_all('/\d+/', (string) $row['nombre'], $numbers);
        $step = collect($numbers[0])->map(fn ($n) => (int) $n)->first(fn ($n) => $n >= 50);

        return $step ?: max(1, (int) $row['ciclo']);
    }

    private static function key(string $name): string
    {
        return Str::upper(preg_replace('/[^A-Z0-9]/i', '', Str::ascii($name)));
    }
}
