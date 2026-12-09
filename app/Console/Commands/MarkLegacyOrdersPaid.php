<?php

namespace App\Console\Commands;

use App\Models\PurchaseOrder;
use App\Services\SystemAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Los pedidos importados de SISAD llegan como "No pagado" porque SISAD no registra pagos
 * desde 2014. Este comando marca como pagados los de SISAD hasta una fecha, para que el
 * reporte de "por pagar" muestre solo lo que de verdad se debe.
 */
class MarkLegacyOrdersPaid extends Command
{
    protected $signature = 'compras:marcar-pagados-sisad
        {--hasta= : Fecha (AAAA-MM-DD): se marcan los pedidos de SISAD con fecha igual o anterior}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Marca como pagados los pedidos importados de SISAD hasta una fecha';

    public function handle(): int
    {
        if (! $this->option('hasta')) {
            $this->error('Indica la fecha con --hasta=AAAA-MM-DD.');

            return self::FAILURE;
        }

        try {
            $until = Carbon::parse($this->option('hasta'))->toDateString();
        } catch (\Throwable) {
            $this->error('La fecha no es válida.');

            return self::FAILURE;
        }

        $query = PurchaseOrder::query()
            ->where('legacy_source', 'sisad')
            ->whereIn('status', [PurchaseOrder::STATUS_AUTHORIZED, PurchaseOrder::STATUS_RECEIVED])
            ->where('payment_status', 'unpaid')
            ->whereDate('ordered_on', '<=', $until);

        $count = (clone $query)->count();
        $totals = (clone $query)->selectRaw('currency, SUM(total) AS amount')->groupBy('currency')->pluck('amount', 'currency');

        $this->line("Pedidos de SISAD no pagados con fecha hasta {$until}: {$count}");
        foreach ($totals as $currency => $amount) {
            $this->line('  '.$currency.': $'.number_format((float) $amount, 2));
        }

        if (! $this->option('aplicar')) {
            $this->comment('Simulación: no se guardó nada. Repite con --aplicar para marcarlos como pagados.');

            return self::SUCCESS;
        }

        $updated = $query->update([
            'payment_status' => 'paid',
            'paid_amount' => \Illuminate\Support\Facades\DB::raw('total'),
            'updated_at' => now(),
        ]);
        app(SystemAudit::class)->record('updated', "{$updated} pedidos de SISAD hasta {$until} marcados como pagados.", [
            'subject_type' => 'purchase_orders',
        ]);

        $this->info("{$updated} pedidos marcados como pagados.");

        return self::SUCCESS;
    }
}
