<?php

namespace App\Console\Commands;

use App\Models\CostCenter;
use App\Models\LegacyWarehouseMovement;
use App\Models\Part;
use App\Models\WarehouseEntry;
use App\Models\WarehouseLocation;
use App\Services\SystemAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Corre en Hostinger por SSH. Carga el almacén de SISAD:
 *  - Catálogo: cada material de SISAD queda como material de este sistema (clave = clave SISAD).
 *  - Saldo inicial: una entrada "Saldo inicial SISAD" en el almacén elegido con la existencia de
 *    SISAD a la fecha de corte. Se carga una sola vez.
 *  - Historial: entradas y salidas de SISAD solo para consulta (no afectan existencias).
 * Sin --aplicar solo muestra lo que haría.
 */
class SisadImportWarehouse extends Command
{
    public const OPENING_TYPE = 'Saldo inicial SISAD';

    protected $signature = 'sisad:importar-almacen
        {archivo : Archivo JSON generado por sisad:exportar-almacen}
        {--almacen=INDIRECTOS-MATRIZ : Clave del centro de costos que recibe el saldo inicial}
        {--corte= : Fecha del saldo inicial (AAAA-MM-DD). Por omisión, la fecha de la exportación}
        {--sin-saldo : Carga catálogo e historial, pero no el saldo inicial}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Carga catálogo, saldo inicial e historial del almacén de SISAD';

    public function handle(): int
    {
        $path = $this->argument('archivo');
        if (! is_file($path)) {
            $this->error('No se encontró el archivo: '.$path);

            return self::FAILURE;
        }

        try {
            $payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            $this->error('El archivo no es un JSON válido: '.$exception->getMessage());

            return self::FAILURE;
        }

        if (($payload['source'] ?? null) !== 'sisad' || ($payload['type'] ?? null) !== 'almacen' || ! is_array($payload['materials'] ?? null)) {
            $this->error('El archivo no es una exportación de almacén de SISAD.');

            return self::FAILURE;
        }

        $costCenter = CostCenter::where('code', $this->option('almacen'))->first();
        if (! $costCenter) {
            $this->error('No existe el centro de costos '.$this->option('almacen').'.');

            return self::FAILURE;
        }

        $cutoff = Carbon::parse($this->option('corte') ?: ($payload['generated_at'] ?? now()))->startOfDay();
        $apply = (bool) $this->option('aplicar');
        $withOpening = ! $this->option('sin-saldo');
        $openingExists = WarehouseEntry::where('cost_center_id', $costCenter->id)->where('entry_type', self::OPENING_TYPE)->exists();

        $catalog = ['nuevo' => 0, 'actualizado' => 0, 'vinculado' => 0, 'sin cambios' => 0, 'omitido' => 0];
        $opening = ['materiales' => 0, 'piezas' => 0.0, 'valor' => 0.0, 'negativos' => 0, 'ubicaciones' => 0];
        $history = ['entradas' => 0, 'salidas' => 0, 'sin material' => 0];

        $run = function () use ($payload, $costCenter, $cutoff, $apply, $withOpening, $openingExists, &$catalog, &$opening, &$history) {
            // 1. Catálogo.
            $partIds = [];
            $openingLines = [];
            $byLegacy = Part::whereNotNull('legacy_code')->get()->keyBy(fn ($part) => strtoupper($part->legacy_code));
            $usedIdentities = [];

            foreach ($payload['materials'] as $record) {
                $code = Str::limit(trim((string) ($record['id_material'] ?? '')), 30, '');
                $name = Str::limit(Str::squish((string) ($record['nom_material'] ?? '')), 150, '');
                if ($code === '' || $name === '') {
                    $catalog['omitido']++;

                    continue;
                }

                $attributes = [
                    'clave' => $code,
                    'name' => $name,
                    'unit_cost' => round(max(0, (float) ($record['costo_unidad'] ?? 0)), 2),
                    'unit' => isset($record['unidad_medida']) ? Str::limit($record['unidad_medida'], 20, '') : null,
                    'category' => isset($record['categoria']) && $record['categoria'] !== 'SIN CATEGORIA' ? Str::limit($record['categoria'], 100, '') : null,
                    'line' => isset($record['linea_articulo']) ? Str::limit($record['linea_articulo'], 60, '') : null,
                    'min_stock' => round(max(0, (float) ($record['nivel_minimo'] ?? 0)), 2),
                    'max_stock' => round(max(0, (float) ($record['nivel_maximo'] ?? 0)), 2),
                    'barcode' => isset($record['codigo_barras']) && $record['codigo_barras'] !== 'N/A' ? Str::limit($record['codigo_barras'], 40, '') : null,
                    'currency' => match (strtoupper((string) ($record['moneda'] ?? ''))) {
                        'DOLARES' => 'USD', 'EUROS' => 'EUR', default => 'MXN',
                    },
                ];

                $part = $byLegacy->get(strtoupper($code));
                $status = 'actualizado';
                if (! $part) {
                    // Mismo nombre que un material ya capturado aquí sin clave de SISAD: se vincula.
                    $characteristics = [];
                    $identity = Part::identityKey($name, $characteristics);
                    $local = isset($usedIdentities[$identity]) ? null : Part::where('identity_key', $identity)->whereNull('legacy_code')->first();
                    if (isset($usedIdentities[$identity]) || (! $local && Part::where('identity_key', $identity)->exists())) {
                        // Dos materiales de SISAD con el mismo nombre: se distinguen por su clave.
                        $characteristics = ['Clave SISAD '.$code];
                        $identity = Part::identityKey($name, $characteristics);
                    }
                    $usedIdentities[$identity] = true;
                    $part = $local ?? new Part(['characteristics' => $characteristics, 'active' => true, 'entry_type' => 'SISAD']);
                    $status = $local ? 'vinculado' : 'nuevo';
                    if ($local) {
                        unset($attributes['name'], $attributes['clave']);
                        $attributes['clave'] = $local->clave ?: $code;
                    }
                    $attributes['legacy_code'] = $code;
                } else {
                    $usedIdentities[$part->identity_key] = true;
                    if ($part->characteristics) {
                        unset($attributes['name']);
                    }
                }

                $part->fill($attributes);
                if ($part->exists && ! $part->isDirty()) {
                    $status = 'sin cambios';
                }
                if ($apply && $part->isDirty()) {
                    $part->save();
                }
                $catalog[$status]++;
                $partIds[strtoupper($code)] = $part->id;
                if ($apply && ($attributes['min_stock'] > 0 || $attributes['max_stock'] > 0)) {
                    \App\Models\WarehouseStockLevel::updateOrCreate(
                        ['cost_center_id' => $costCenter->id, 'part_id' => $part->id],
                        ['min_quantity' => $attributes['min_stock'], 'max_quantity' => max($attributes['max_stock'], $attributes['min_stock'])],
                    );
                }

                $stock = round((float) ($record['existencia'] ?? 0), 2);
                if ($stock < 0) {
                    $opening['negativos']++;
                }
                if ($stock > 0) {
                    $openingLines[] = ['code' => $code, 'quantity' => $stock, 'location' => $record['ubicacion'] ?? null,
                        'unit_cost' => $attributes['unit_cost'], 'currency' => $attributes['currency']];
                    $opening['materiales']++;
                    $opening['piezas'] += $stock;
                    $opening['valor'] += $stock * $attributes['unit_cost'];
                }
            }

            // 2. Saldo inicial (una sola vez por almacén).
            if ($withOpening && ! $openingExists && $openingLines) {
                $locations = $costCenter->warehouseLocations()->get()->keyBy(fn ($location) => $location->normalized_name.'|'.$location->level);
                $opening['ubicaciones'] = collect($openingLines)->pluck('location')->filter()
                    ->map(fn ($name) => WarehouseLocation::normalizeName($name))->unique()
                    ->reject(fn ($name) => $locations->has($name.'|1'))->count();

                if ($apply) {
                    $entry = WarehouseEntry::create([
                        'cost_center_id' => $costCenter->id,
                        'entry_type' => self::OPENING_TYPE,
                        'entry_date' => $cutoff,
                        'registered_by_username' => 'SISAD',
                    ]);
                    $entry->update(['entry_key' => 'ENT-'.$cutoff->format('Ymd').'-'.str_pad((string) $entry->id, 5, '0', STR_PAD_LEFT)]);

                    $rows = [];
                    foreach ($openingLines as $line) {
                        $locationId = null;
                        if ($line['location']) {
                            $key = WarehouseLocation::normalizeName($line['location']).'|1';
                            if (! $locations->has($key)) {
                                $locations->put($key, WarehouseLocation::create([
                                    'cost_center_id' => $costCenter->id, 'name' => Str::limit($line['location'], 100, ''), 'level' => 1, 'active' => true,
                                ]));
                            }
                            $locationId = $locations->get($key)->id;
                        }
                        $rows[] = [
                            'warehouse_entry_id' => $entry->id, 'part_id' => $partIds[strtoupper($line['code'])],
                            'warehouse_location_id' => $locationId, 'quantity' => $line['quantity'],
                            'unit_cost' => $line['unit_cost'], 'currency' => $line['currency'], 'remaining_quantity' => $line['quantity'],
                            'created_at' => now(), 'updated_at' => now(),
                        ];
                    }
                    foreach (array_chunk($rows, 500) as $chunk) {
                        DB::table('warehouse_entry_materials')->insert($chunk);
                    }
                }
            }

            // 3. Historial: se reemplaza completo en cada carga.
            if ($apply) {
                LegacyWarehouseMovement::query()->delete();
            }
            $rows = [];
            foreach (['entrada' => $payload['entries'] ?? [], 'salida' => $payload['exits'] ?? []] as $type => $records) {
                foreach ($records as $record) {
                    $code = trim((string) ($record['material'] ?? ''));
                    $date = (string) ($record['fecha'] ?? '');
                    if ($date === '' || str_starts_with($date, '0000')) {
                        continue;
                    }
                    $known = array_key_exists(strtoupper($code), $partIds);
                    if (! $known) {
                        $history['sin material']++;
                    }
                    $history[$type === 'entrada' ? 'entradas' : 'salidas']++;
                    $rows[] = [
                        'type' => $type,
                        'folio' => Str::limit((string) $record['folio'], 20, ''),
                        'moved_on' => substr($date, 0, 10),
                        'material_code' => $code === '' ? null : Str::limit($code, 30, ''),
                        'part_id' => $known ? $partIds[strtoupper($code)] : null,
                        'material_name' => Str::limit((string) ($record['nom_material'] ?? 'Sin nombre'), 150, ''),
                        'unit' => isset($record['unidad']) ? Str::limit($record['unidad'], 20, '') : null,
                        'quantity' => round((float) ($record['cantidad'] ?? 0), 4),
                        'unit_cost' => round((float) ($record['costo_unidad'] ?? 0), 4),
                        'total_cost' => round((float) ($record['costo_total'] ?? 0), 2),
                        'currency' => isset($record['moneda']) ? Str::limit($record['moneda'], 10, '') : null,
                        'counterpart' => Str::limit((string) ($type === 'entrada' ? ($record['proveedor'] ?? '') : ($record['solicitante'] ?? '')), 120, '') ?: null,
                        'destination' => isset($record['destino']) ? Str::limit($record['destino'], 120, '') : null,
                        'department' => isset($record['departamento']) ? Str::limit($record['departamento'], 60, '') : null,
                        'document' => Str::limit((string) ($type === 'entrada' ? ($record['no_factura'] ?? '') : ($record['no_vale'] ?? '')), 40, '') ?: null,
                        'related_folio' => isset($record['requisicion']) ? Str::limit($record['requisicion'], 20, '') : null,
                        'equipment' => isset($record['equipo']) ? Str::limit($record['equipo'], 30, '') : null,
                        'created_at' => now(), 'updated_at' => now(),
                    ];
                    if ($apply && count($rows) >= 500) {
                        DB::table('legacy_warehouse_movements')->insert($rows);
                        $rows = [];
                    }
                }
            }
            if ($apply && $rows) {
                DB::table('legacy_warehouse_movements')->insert($rows);
            }
        };

        $apply ? DB::transaction($run) : $run();

        $this->line('Catálogo de materiales:');
        $this->table(array_map('ucfirst', array_keys($catalog)), [array_values($catalog)]);

        if (! $withOpening) {
            $this->line('Saldo inicial: no se carga (--sin-saldo).');
        } elseif ($openingExists) {
            $this->warn('Saldo inicial: ya estaba cargado en '.$costCenter->name.'; no se vuelve a cargar.');
        } else {
            $this->line('Saldo inicial en '.$costCenter->name.' al '.$cutoff->format('d/m/Y').': '.$opening['materiales'].' materiales con existencia, '
                .number_format($opening['piezas'], 2).' unidades, valor aprox. $'.number_format($opening['valor'], 2)
                .', '.$opening['ubicaciones'].' ubicaciones nuevas.');
        }
        if ($opening['negativos']) {
            $this->warn($opening['negativos'].' materiales tienen existencia negativa en SISAD; entran con existencia 0.');
        }

        $this->line('Historial desde '.($payload['since'] ?? '?').': '.$history['entradas'].' partidas de entrada y '.$history['salidas']
            .' de salida ('.$history['sin material'].' con una clave que ya no está en el catálogo).');

        if ($apply) {
            app(SystemAudit::class)->record('created', 'Importación del almacén de SISAD en '.$costCenter->name.'.', ['subject_type' => 'warehouse_entries']);
            $this->info('Cambios guardados.');
        } else {
            $this->comment('Simulación: no se guardó nada. Repite con --aplicar para cargar el almacén.');
        }

        return self::SUCCESS;
    }
}
