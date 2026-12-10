<?php

namespace App\Console\Commands;

use App\Models\LabSample;
use App\Services\SystemAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carga el JSON de sisad:exportar-laboratorio. Cada muestra se busca por su clave de SISAD y sus rupturas se reemplazan, así que
 * se puede repetir. El folio es el de la prueba de SISAD (PBM...); las muestras que nunca se probaron reciben uno nuevo.
 */
class SisadImportLab extends Command
{
    protected $signature = 'sisad:importar-laboratorio
        {archivo : JSON generado por sisad:exportar-laboratorio}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Importa las muestras y pruebas de resistencia de SISAD';

    public function handle(): int
    {
        $path = $this->argument('archivo');
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($data) || ($data['type'] ?? null) !== 'laboratorio') {
            $this->error('El archivo no existe o no es una exportación de laboratorio de SISAD.');

            return self::FAILURE;
        }

        $text = fn ($v, int $max) => ($v = trim(preg_replace('/\s+/', ' ', (string) $v))) === '' || $v === 'N/A' ? null : Str::limit($v, $max, '');
        $breaks = collect($data['breaks'])->groupBy(fn ($b) => trim($b['prueba']));
        $stats = ['muestras' => 0, 'rupturas' => 0, 'sin_prueba' => 0];

        DB::beginTransaction();
        try {
            // Primero las que traen folio de SISAD para que los folios nuevos sigan después de ellos.
            foreach (collect($data['samples'])->sortBy(fn ($s) => $s['prueba'] ? 0 : 1) as $s) {
                $legacyId = Str::limit(trim($s['id']), 120, '');
                $sample = LabSample::firstOrNew(['legacy_id' => $legacyId]);
                $castOn = substr((string) $s['colado'], 0, 10);
                $sample->fill([
                    'location' => $text($s['ubicacion'], 150) ?? $legacyId, 'mix' => $text($s['mezcla'], 60), 'sample_type' => $text($s['tipo'], 60),
                    'cast_on' => $castOn, 'slump' => (float) $s['revenimiento'] ?: null, 'design_strength' => (float) $s['fc'] ?: 250,
                    'diameter' => (float) $s['diametro'] ?: 7, 'notes' => $s['numero'] ? 'Muestra '.trim($s['numero']).' en SISAD' : null,
                ]);
                $sample->folio ??= $s['prueba'] ? trim($s['prueba']) : LabSample::nextFolio(now()->parse($castOn));
                $sample->save();
                $sample->breaks()->delete();
                foreach ($breaks->get(trim((string) $s['prueba']), []) as $b) {
                    $sample->breaks()->create(['age_days' => (int) $b['edad'], 'tested_on' => substr((string) $b['fecha'], 0, 10), 'load_kg' => (float) $b['carga'],
                        'notes' => $text($b['observaciones'], 500)]);
                    $stats['rupturas']++;
                }
                $stats['muestras']++;
                $s['prueba'] ?: $stats['sin_prueba']++;
            }
            $this->option('aplicar') ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if ($this->option('aplicar')) {
            app(SystemAudit::class)->record('imported', 'Importación de laboratorio de SISAD: '.$stats['muestras'].' muestras, '.$stats['rupturas'].' rupturas.',
                ['subject_type' => 'lab_samples']);
        }
        $this->table(['Muestras', 'Rupturas', 'Muestras sin probar'], [$stats]);
        $this->comment($this->option('aplicar') ? 'Listo.' : 'Simulación: no se guardó nada. Repite con --aplicar para cargar.');

        return self::SUCCESS;
    }
}
