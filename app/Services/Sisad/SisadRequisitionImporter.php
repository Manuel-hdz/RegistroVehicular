<?php

namespace App\Services\Sisad;

use App\Console\Commands\SisadExportRequisitions;
use App\Models\CostCenter;
use App\Models\Requisition;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carga requisiciones exportadas de SISAD. Se puede correr varias veces mientras SISAD
 * siga en uso: las que ya existen se actualizan con el estado que traiga SISAD.
 */
class SisadRequisitionImporter
{
    /**
     * @param  array<int, array<string, mixed>>  $records
     * @return array{rows: array<int, array<string, string>>, summary: array<string, int>, unmapped_databases: array<string, int>, unknown_states: array<string, int>}
     */
    public function import(array $records, bool $apply): array
    {
        $config = config('sisad.requisitions');
        $costCenterId = CostCenter::where('code', $config['default_cost_center_code'])->value('id');
        if (! $costCenterId) {
            throw new \RuntimeException('No existe el centro de costos '.$config['default_cost_center_code'].'.');
        }

        $usersByName = User::query()->get(['id', 'name'])
            ->keyBy(fn (User $user) => SisadExportRequisitions::normalize($user->name));

        $rows = [];
        $summary = ['nueva' => 0, 'actualizada' => 0, 'sin cambios' => 0, 'omitida' => 0];
        $unmappedDatabases = [];
        $unknownStates = [];
        $takenFolios = [];

        $run = function () use ($records, $apply, $config, $costCenterId, $usersByName, &$rows, &$summary, &$unmappedDatabases, &$unknownStates, &$takenFolios) {
            foreach ($records as $record) {
                $database = (string) ($record['base'] ?? '');
                $legacyFolio = trim((string) ($record['folio'] ?? ''));
                if ($database === '' || $legacyFolio === '' || empty($record['fecha_req'])) {
                    $summary['omitida']++;
                    $rows[] = $this->row($record, '', '', 'omitida', 'Sin base, folio o fecha');

                    continue;
                }

                $department = $config['databases'][$database] ?? null;
                if ($department === null) {
                    $unmappedDatabases[$database] = ($unmappedDatabases[$database] ?? 0) + 1;
                }

                $state = SisadExportRequisitions::normalize($record['estado'] ?? '');
                $status = $config['states'][$state] ?? null;
                if ($status === null) {
                    $unknownStates[$state] = ($unknownStates[$state] ?? 0) + 1;
                    $status = Requisition::STATUS_PENDING;
                }

                $items = $this->items($record['partidas'] ?? [], $config['item_states']);
                $date = Carbon::parse($record['fecha_req'])->startOfDay();
                $preparedBy = $record['elaborador_req'] ?? null;

                $attributes = [
                    'department' => $department,
                    'cost_center_id' => $costCenterId,
                    'requester_name' => Str::limit($record['solicitante_req'] ?? $preparedBy ?? 'SISAD', 150, ''),
                    'requested_by_user_id' => $usersByName[SisadExportRequisitions::normalize($preparedBy)]->id ?? null,
                    'prepared_by_name' => $preparedBy ? Str::limit($preparedBy, 150, '') : null,
                    'requested_on' => $date->toDateString(),
                    'priority' => $config['priorities'][SisadExportRequisitions::normalize($record['prioridad'] ?? '')] ?? 'media',
                    'justification' => $record['justificacion_tec'] ?? null,
                    'observations' => trim(implode("\n", array_filter([
                        $record['observaciones'] ?? null,
                        ! empty($record['area_solicitante']) ? 'Área solicitante: '.$record['area_solicitante'] : null,
                    ]))) ?: null,
                    'status' => $status,
                    'authorization_comment' => $this->meaningful($record['comentario_aut'] ?? null),
                    'purchasing_comment' => $this->meaningful($record['comentario_compras'] ?? null),
                ];

                $existing = Requisition::where('legacy_source', $config['source'])
                    ->where('legacy_database', $database)
                    ->where('legacy_folio', $legacyFolio)
                    ->with('items')
                    ->first();

                if ($existing) {
                    $changed = $existing->status !== $status
                        || $existing->items->pluck('status', 'line_number')->sortKeys()->all() !== collect($items)->pluck('status', 'line_number')->sortKeys()->all()
                        || $existing->purchasing_comment !== $attributes['purchasing_comment'];
                    if (! $changed) {
                        $summary['sin cambios']++;
                        $rows[] = $this->row($record, $existing->folio, $status, 'sin cambios', '');

                        continue;
                    }

                    if ($apply) {
                        $existing->update($attributes);
                        $existing->items()->delete();
                        $existing->items()->createMany($items);
                    }
                    $summary['actualizada']++;
                    $rows[] = $this->row($record, $existing->folio, $status, 'actualizada', $existing->status.' → '.$status);

                    continue;
                }

                $folio = $this->availableFolio($legacyFolio, $database, $takenFolios);
                $takenFolios[$folio] = true;
                if ($apply) {
                    $requisition = new Requisition($attributes + [
                        'folio' => $folio,
                        'legacy_source' => $config['source'],
                        'legacy_database' => $database,
                        'legacy_folio' => $legacyFolio,
                    ]);
                    $requisition->created_at = $date;
                    $requisition->save();
                    $requisition->items()->createMany($items);
                }
                $summary['nueva']++;
                $rows[] = $this->row($record, $folio, $status, 'nueva', count($items).' partidas'.($department ? '' : ', sin departamento'));
            }
        };

        $apply ? DB::transaction($run) : $run();

        ksort($unmappedDatabases);
        ksort($unknownStates);

        return [
            'rows' => $rows,
            'summary' => $summary,
            'unmapped_databases' => $unmappedDatabases,
            'unknown_states' => $unknownStates,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function items(array $partidas, array $itemStates): array
    {
        $items = [];
        foreach (array_values($partidas) as $index => $partida) {
            $status = $itemStates[(int) ($partida['estado'] ?? 1)] ?? 'pending';
            $equipment = $partida['id_equipo'] ?? null;
            $account = implode('-', array_filter([
                $partida['id_control_costos'] ?? null, $partida['id_cuentas'] ?? null, $partida['id_subcuentas'] ?? null,
            ]));

            $items[] = [
                'line_number' => (int) ($partida['partida'] ?? 0) ?: $index + 1,
                'material_name' => Str::limit($partida['descripcion'] ?? 'Sin descripción', 180, ''),
                'quantity' => round((float) ($partida['cant_req'] ?? 0), 2),
                'unit' => isset($partida['unidad_medida']) ? Str::limit($partida['unidad_medida'], 20, '') : null,
                'application' => isset($partida['aplicacion']) ? Str::limit($partida['aplicacion'], 150, '') : null,
                'status' => $status,
                'status_changed_on' => ! empty($partida['fecha_estado']) && ! str_starts_with((string) $partida['fecha_estado'], '0000')
                    ? $partida['fecha_estado'] : null,
                'unit_price' => (float) ($partida['precio_unit'] ?? 0) ?: null,
                'currency' => $partida['tipo_moneda'] ?? null,
                'delivered_quantity' => (float) ($partida['cant_entrega'] ?? 0),
                'comments' => isset($partida['comentarios']) ? Str::limit($partida['comentarios'], 255, '') : null,
                'legacy_material_code' => isset($partida['material']) ? Str::limit($partida['material'], 30, '') : null,
                'legacy_equipment' => $equipment && SisadExportRequisitions::normalize($equipment) !== 'N/A' ? Str::limit($equipment, 30, '') : null,
                'legacy_cost_account' => $account !== '' ? Str::limit($account, 40, '') : null,
                'is_ordered' => in_array($status, ['ordered', 'in_transit', 'delivered'], true),
                'is_in_storage' => $status === 'delivered',
            ];
        }

        usort($items, fn ($a, $b) => $a['line_number'] <=> $b['line_number']);

        return $items;
    }

    /** El folio de SISAD se conserva; si otra base ya lo usó se le agrega -2, -3… (el original queda en legacy_folio). */
    private function availableFolio(string $legacyFolio, string $database, array $taken): string
    {
        $candidates = [$legacyFolio];
        for ($n = 2; $n <= 9; $n++) {
            $candidates[] = Str::limit($legacyFolio, 17, '').'-'.$n;
        }
        foreach ($candidates as $candidate) {
            if (! isset($taken[$candidate]) && ! Requisition::where('folio', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new \RuntimeException("No hay folio libre para {$legacyFolio} de {$database}.");
    }

    private function meaningful(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' || in_array(Str::upper($value), ['N/A', 'NA', '-'], true) ? null : Str::limit($value, 255, '');
    }

    /** @return array<string, string> */
    private function row(array $record, string $folio, string $status, string $state, string $detail): array
    {
        return [
            'base' => (string) ($record['base'] ?? ''),
            'folio_sisad' => (string) ($record['folio'] ?? ''),
            'folio' => $folio,
            'estado_sisad' => (string) ($record['estado'] ?? ''),
            'estatus' => $status,
            'estado' => $state,
            'detalle' => $detail,
        ];
    }
}
