<?php

namespace App\Console\Commands;

use App\Models\CostCenter;
use App\Models\WarehouseEntryMaterial;
use App\Models\WarehouseMaterialExit;
use App\Services\SystemAudit;
use App\Services\WarehouseCosting;
use Illuminate\Console\Command;

/**
 * Recalcula el costo PEPS de todas las salidas: llena de nuevo las capas (entradas) y repite las
 * salidas en orden de fecha. Se corre una vez después de la migración 061, o si se corrigen datos.
 */
class RecalculateWarehouseCosts extends Command
{
    protected $signature = 'almacen:recalcular-costos
        {--almacen= : Clave del centro de costos. Sin ella, todos los almacenes}
        {--aplicar : Guarda los cambios. Sin esta opción solo muestra lo que se recalcularía}';

    protected $description = 'Recalcula el costo PEPS de las salidas de almacén';

    public function handle(): int
    {
        $costCenter = null;
        if ($this->option('almacen')) {
            $costCenter = CostCenter::where('code', $this->option('almacen'))->first();
            if (! $costCenter) {
                $this->error('No existe el centro de costos '.$this->option('almacen').'.');

                return self::FAILURE;
            }
        }
        $scope = $costCenter ? $costCenter->name : 'todos los almacenes';

        if (! $this->option('aplicar')) {
            $layers = WarehouseEntryMaterial::when($costCenter, fn ($q) => $q->whereHas('entry', fn ($e) => $e->where('cost_center_id', $costCenter->id)))->count();
            $exits = WarehouseMaterialExit::when($costCenter, fn ($q) => $q->where('cost_center_id', $costCenter->id))->count();
            $this->line("Se recalcularían {$exits} salidas contra {$layers} partidas de entrada en {$scope}.");
            $this->comment('Simulación: no se guardó nada. Repite con --aplicar para recalcular.');

            return self::SUCCESS;
        }

        $result = WarehouseCosting::rebuild($costCenter?->id);
        app(SystemAudit::class)->record('updated', "Costos PEPS recalculados en {$scope}: {$result['exits']} salidas.", ['subject_type' => 'warehouse_material_exits']);

        $this->info("Recalculadas {$result['exits']} salidas contra {$result['layers']} partidas de entrada en {$scope}.");
        if ($result['uncovered']) {
            $this->warn("{$result['uncovered']} salidas no tenían entradas suficientes en su almacén; esa parte se costeó al costo del material.");
        }

        return self::SUCCESS;
    }
}
