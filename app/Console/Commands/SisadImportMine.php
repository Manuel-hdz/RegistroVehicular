<?php

namespace App\Console\Commands;

use App\Models\MineAdvance;
use App\Services\SystemAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Carga el JSON de sisad:exportar-desarrollo. Cada avance se busca por su folio de SISAD (BAV...) y sus explosivos se reemplazan: se puede repetir. */
class SisadImportMine extends Command
{
    protected $signature = 'sisad:importar-desarrollo
        {archivo : JSON generado por sisad:exportar-desarrollo}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Importa el avance de obra de desarrollo de SISAD';

    public function handle(): int
    {
        $path = $this->argument('archivo');
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($data) || ($data['type'] ?? null) !== 'desarrollo') {
            $this->error('El archivo no existe o no es una exportación de desarrollo de SISAD.');

            return self::FAILURE;
        }

        $text = fn ($v, int $max) => in_array($v = Str::upper(trim(preg_replace('/\s+/', ' ', (string) $v))), ['', 'N/A'], true) ? null : Str::limit($v, $max, '');
        $shift = fn ($v) => match (Str::upper(trim((string) $v))) { 'PRIMERA' => 'TURNO DE PRIMERA', 'SEGUNDA' => 'TURNO DE SEGUNDA', 'TERCERA' => 'TURNO DE TERCERA', default => null };
        $explosives = collect($data['explosives'])->groupBy(fn ($e) => trim($e['avance']));
        $stats = ['avances' => 0, 'explosivos' => 0, 'sin_fecha' => 0];

        DB::beginTransaction();
        try {
            foreach ($data['advances'] as $a) {
                $date = substr((string) $a['fecha'], 0, 10);
                if ($date < '1990-01-01') {
                    $stats['sin_fecha']++;

                    continue;
                }
                $advance = MineAdvance::updateOrCreate(['folio' => trim($a['id'])], [
                    'advanced_on' => $date, 'shift' => $shift($a['turno_voladura']) ?? $shift($a['turno_jumbo']), 'client' => $text($a['cliente'], 60),
                    'area' => $text($a['area'], 60), 'block' => $text($a['bloque'], 60), 'work' => $text($a['obra'], 120) ?? 'SIN OBRA',
                    'section' => (float) $a['machote'] ?: null, 'advance' => round((float) $a['avance'], 2), 'shots' => $a['disparos'] !== null ? (int) $a['disparos'] : null,
                    'hole_length' => (float) $a['longitud'] ?: null, 'holes_drilled' => $a['barrenos'] !== null ? (int) $a['barrenos'] : null,
                    'anchors' => $a['anclas'] !== null ? (int) $a['anclas'] : null, 'notes' => $text($a['observaciones'], 300),
                ]);
                $advance->explosives()->delete();
                foreach ($explosives->get(trim($a['id']), []) as $e) {
                    $advance->explosives()->create(['product' => $text($e['nombre'], 60), 'unit' => $text($e['medida'], 10), 'quantity' => (float) $e['cantidad']]);
                    $stats['explosivos']++;
                }
                $stats['avances']++;
            }
            $this->option('aplicar') ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if ($this->option('aplicar')) {
            app(SystemAudit::class)->record('imported', 'Importación de desarrollo de SISAD: '.$stats['avances'].' avances.', ['subject_type' => 'mine_advances']);
        }
        $this->table(['Avances', 'Consumos de explosivo', 'Sin fecha (omitidos)'], [$stats]);
        $this->comment($this->option('aplicar') ? 'Listo.' : 'Simulación: no se guardó nada. Repite con --aplicar para cargar.');

        return self::SUCCESS;
    }
}
