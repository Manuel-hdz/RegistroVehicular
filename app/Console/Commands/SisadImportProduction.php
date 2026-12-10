<?php

namespace App\Console\Commands;

use App\Models\ConcretePour;
use App\Models\ProductionBudget;
use App\Models\ProductionLog;
use App\Services\SystemAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carga el JSON de sisad:exportar-produccion; se puede repetir. Los colados de SISAD no tienen clave propia: cada uno se identifica
 * por la huella de sus datos, y al repetir no se toca el estado de pago que ya se haya cambiado aquí.
 */
class SisadImportProduction extends Command
{
    protected $signature = 'sisad:importar-produccion
        {archivo : JSON generado por sisad:exportar-produccion}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Importa la producción diaria, presupuesto y colados de SISAD';

    public function handle(): int
    {
        $path = $this->argument('archivo');
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($data) || ($data['type'] ?? null) !== 'produccion') {
            $this->error('El archivo no existe o no es una exportación de producción de SISAD.');

            return self::FAILURE;
        }

        $text = fn ($v, int $max) => in_array($v = trim(preg_replace('/\s+/', ' ', (string) $v)), ['', 'N/A'], true) ? null : Str::limit($v, $max, '');
        $date = fn ($v) => ($v = substr((string) $v, 0, 10)) > '1990-01-01' ? $v : null;
        $now = now();

        DB::beginTransaction();
        try {
            $logs = collect($data['logs'])->filter(fn ($l) => $date($l['fecha']) && (float) $l['volumen'] > 0)->map(fn ($l) => [
                'legacy_id' => $l['destino_id'].'|'.$l['fecha'].'|'.$l['concepto'], 'produced_on' => $l['fecha'],
                'destination' => $text($l['destino'], 60) ?? 'DESTINO '.$l['destino_id'], 'volume' => round((float) $l['volumen'], 2),
                'notes' => $text($l['observaciones'], 200), 'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($logs->chunk(500) as $chunk) {
                ProductionLog::upsert($chunk->values()->all(), ['legacy_id'], ['produced_on', 'destination', 'volume', 'notes', 'updated_at']);
            }

            foreach ($data['budgets'] as $b) {
                ProductionBudget::updateOrCreate(['legacy_id' => (int) $b['id']], ['destination' => $text($b['destino'], 60) ?? 'SIN DESTINO',
                    'starts_on' => $b['inicio'], 'ends_on' => $b['fin'], 'volume' => (float) $b['volumen']]);
            }

            $seen = [];
            $pours = collect($data['pours'])->filter(fn ($p) => $date($p['fecha']))->map(function ($p) use ($text, $now, &$seen) {
                $hash = md5(json_encode([$p['fecha'], $p['concepto'], trim($p['cliente']), trim($p['colado']), trim((string) $p['remision']), $p['volumen'], $p['costo']]));
                $seen[$hash] = ($seen[$hash] ?? 0) + 1;

                return [
                    'legacy_id' => $hash.'#'.$seen[$hash], 'poured_on' => $p['fecha'], 'client' => $text($p['cliente'], 120) ?? 'SIN CLIENTE',
                    // En SISAD "observaciones" guarda el tipo de concreto (CONCRETO 250/20/NT).
                    'location' => $text($p['colado'], 150), 'mix' => $text($p['observaciones'], 60),
                    'pour_type' => Str::upper(trim((string) $p['tipo'])) === 'BOMBEO' ? 'BOMBEO' : 'TIRO DIRECTO', 'volume' => round((float) $p['volumen'], 2),
                    'delivery_notes' => $text(rtrim((string) $p['remision'], '- '), 60), 'with_invoice' => in_array(Str::upper(trim((string) $p['factura'])), ['SI', '1'], true),
                    'paid' => Str::upper(trim((string) $p['pagado'])) === 'SI', 'amount' => (float) $p['costo'] ?: null,
                    'created_at' => $now, 'updated_at' => $now,
                ];
            });
            $before = ConcretePour::whereNotNull('legacy_id')->count();
            foreach ($pours->chunk(500) as $chunk) {
                // Sin "paid": el pago que se marque aquí manda sobre SISAD.
                ConcretePour::upsert($chunk->values()->all(), ['legacy_id'], ['poured_on', 'client', 'location', 'mix', 'pour_type', 'volume', 'delivery_notes', 'with_invoice', 'amount', 'notes', 'updated_at']);
            }
            $stats = [$logs->count(), count($data['budgets']), $pours->count(), ConcretePour::whereNotNull('legacy_id')->count() - $before];
            $this->option('aplicar') ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if ($this->option('aplicar')) {
            app(SystemAudit::class)->record('imported', 'Importación de producción de SISAD: '.$stats[0].' registros diarios, '.$stats[2].' colados.',
                ['subject_type' => 'production_logs']);
        }
        $this->table(['Registros diarios', 'Presupuestos', 'Colados', 'Colados nuevos'], [$stats]);
        $this->comment($this->option('aplicar') ? 'Listo.' : 'Simulación: no se guardó nada. Repite con --aplicar para cargar.');

        return self::SUCCESS;
    }
}
