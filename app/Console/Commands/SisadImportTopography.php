<?php

namespace App\Console\Commands;

use App\Models\TopographyEstimate;
use App\Services\SystemAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Carga el JSON de sisad:exportar-topografia. Busca por folio de SISAD (EST...): se puede repetir sin duplicar. */
class SisadImportTopography extends Command
{
    protected $signature = 'sisad:importar-topografia
        {archivo : JSON generado por sisad:exportar-topografia}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Importa el histórico de estimaciones de Topografía de SISAD';

    public function handle(): int
    {
        $path = $this->argument('archivo');
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($data) || ($data['type'] ?? null) !== 'topografia') {
            $this->error('El archivo no existe o no es una exportación de Topografía de SISAD.');

            return self::FAILURE;
        }

        $text = fn ($v, int $max) => ($v = trim(preg_replace('/\s+/', ' ', (string) $v))) === '' ? null : Str::limit(Str::upper($v), $max, '');
        $stats = ['estimaciones' => 0, 'sin_fecha' => 0];

        DB::beginTransaction();
        try {
            foreach (array_chunk($data['estimates'], 500) as $chunk) {
                $rows = [];
                foreach ($chunk as $e) {
                    $date = substr((string) $e['fecha'], 0, 10);
                    if ($date < '1990-01-01' || trim((string) $e['id']) === '') {
                        $stats['sin_fecha']++;

                        continue;
                    }
                    $rows[] = ['legacy_id' => trim($e['id']), 'estimated_on' => $date, 'fortnight' => $text($e['quincena'], 30), 'work' => $text($e['obra'], 80) ?? 'SIN OBRA',
                        'work_type' => $text($e['tipo_obra'], 40), 'category' => $text($e['categoria'], 20), 'section' => $text($e['seccion'], 20), 'unit' => $text($e['unidad'], 10),
                        'quantity' => round((float) $e['cantidad'], 2), 'exchange_rate' => (float) $e['t_cambio'] ?: null, 'total_mn' => round((float) $e['total_mn'], 2),
                        'total_usd' => round((float) $e['total_usd'], 2), 'amount' => round((float) $e['importe'], 2), 'created_at' => now(), 'updated_at' => now()];
                }
                TopographyEstimate::upsert($rows, ['legacy_id'], ['estimated_on', 'fortnight', 'work', 'work_type', 'category', 'section', 'unit', 'quantity',
                    'exchange_rate', 'total_mn', 'total_usd', 'amount', 'updated_at']);
                $stats['estimaciones'] += count($rows);
            }
            $this->option('aplicar') ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if ($this->option('aplicar')) {
            app(SystemAudit::class)->record('imported', 'Importación de estimaciones de Topografía de SISAD: '.$stats['estimaciones'].'.', ['subject_type' => 'topography_estimates']);
        }
        $this->table(['Estimaciones', 'Sin fecha (omitidas)'], [$stats]);
        $this->comment($this->option('aplicar') ? 'Listo.' : 'Simulación: no se guardó nada. Repite con --aplicar para cargar.');

        return self::SUCCESS;
    }
}
