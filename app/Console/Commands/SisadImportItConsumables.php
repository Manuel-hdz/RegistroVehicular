<?php

namespace App\Console\Commands;

use App\Models\ItConsumable;
use App\Models\ItConsumableMovement;
use App\Services\SystemAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carga el JSON de sisad:exportar-consumibles. Consumibles y movimientos se buscan por su clave de SISAD, así que se puede
 * repetir. La existencia se toma tal cual de SISAD; los movimientos son historial y no la recalculan.
 */
class SisadImportItConsumables extends Command
{
    protected $signature = 'sisad:importar-consumibles
        {archivo : JSON generado por sisad:exportar-consumibles}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Importa los consumibles de Sistemas de SISAD';

    public function handle(): int
    {
        $path = $this->argument('archivo');
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($data) || ($data['type'] ?? null) !== 'consumibles') {
            $this->error('El archivo no existe o no es una exportación de consumibles de SISAD.');

            return self::FAILURE;
        }

        $clean = fn ($v, int $max) => ($v = Str::upper(trim((string) $v))) === '' ? null : Str::limit($v, $max, '');
        DB::beginTransaction();
        try {
            foreach ($data['consumables'] as $c) {
                ItConsumable::updateOrCreate(['legacy_id' => trim($c['id'])], [
                    'description' => $clean($c['descripcion'], 60) ?? trim($c['id']), 'type' => $clean($c['tipo'], 30),
                    'color' => $clean($c['color'], 20), 'printer' => $clean($c['impresora'], 60), 'stock' => max(0, (int) $c['cantidad']),
                ]);
            }
            $ids = ItConsumable::whereNotNull('legacy_id')->pluck('id', 'legacy_id');
            $before = ItConsumableMovement::whereNotNull('legacy_id')->count();
            $rows = [];
            foreach ($data['movements'] as $m) {
                if (! $consumableId = $ids->get(trim($m['consumible']))) {
                    continue;
                }
                $rows[] = ['legacy_id' => trim($m['id']), 'it_consumable_id' => $consumableId, 'direction' => $m['tipo'] === 'E' ? 'entrada' : 'salida',
                    'moved_on' => $m['fecha'], 'department' => $clean($m['departamento'], 40), 'employee' => $clean(preg_replace('/\s+/', ' ', (string) $m['empleado']), 120),
                    'quantity' => (int) $m['cantidad'], 'created_at' => now(), 'updated_at' => now()];
            }
            foreach (array_chunk($rows, 500) as $chunk) {
                ItConsumableMovement::upsert($chunk, ['legacy_id'], ['it_consumable_id', 'direction', 'moved_on', 'department', 'employee', 'quantity', 'updated_at']);
            }
            $stats = [count($data['consumables']), ItConsumableMovement::whereNotNull('legacy_id')->count() - $before, count($rows), count($data['movements']) - count($rows)];
            $this->option('aplicar') ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if ($this->option('aplicar')) {
            app(SystemAudit::class)->record('imported', 'Importación de consumibles de Sistemas de SISAD: '.$stats[0].' consumibles, '.$stats[2].' movimientos.',
                ['subject_type' => 'it_consumables']);
        }
        $this->table(['Consumibles', 'Movimientos nuevos', 'Movimientos en total', 'Sin consumible'], [$stats]);
        $this->comment($this->option('aplicar') ? 'Listo.' : 'Simulación: no se guardó nada. Repite con --aplicar para cargar.');

        return self::SUCCESS;
    }
}
