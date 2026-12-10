<?php

namespace App\Console\Commands;

use App\Support\MedicalExamForm;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Corre en una PC de la red interna. Solo lee bd_clinica: historiales clínicos con sus secciones y el próximo examen
 * periódico. El JSON trae datos médicos: bórralo en cuanto se importe.
 */
class SisadExportClinic extends Command
{
    protected $signature = 'sisad:exportar-clinica {--output= : Ruta del archivo JSON a generar}';

    protected $description = 'Exporta los historiales clínicos de SISAD a un archivo JSON';

    public function handle(): int
    {
        $db = DB::connection('sisad');
        // Si una sección tiene varios renglones del mismo historial, gana el último.
        $byExam = fn (string $table) => collect($db->select("SELECT * FROM bd_clinica.$table"))->keyBy('historial_clinico_id_historial');
        $sources = collect(MedicalExamForm::SECTIONS)->pluck('source')->unique()->reject(fn ($table) => $table === 'historial_clinico')
            ->mapWithKeys(fn ($table) => [$table => $byExam($table)]);
        $work = collect($db->select('SELECT * FROM bd_clinica.historial_trabajo'))->groupBy('historial_clinico_id_historial');
        $alerts = collect($db->select("SELECT historial_clinico_id_historial, fecha_programada FROM bd_clinica.alerta_examen WHERE estado = '0'"))
            ->pluck('fecha_programada', 'historial_clinico_id_historial');

        $exams = collect($db->select('SELECT * FROM bd_clinica.historial_clinico'))->map(function ($row) use ($sources, $work, $alerts) {
            $data = [];
            foreach (MedicalExamForm::SECTIONS as $section => $definition) {
                $source = $definition['source'] === 'historial_clinico' ? $row : $sources[$definition['source']]->get($row->id_historial);
                foreach (array_keys($definition['fields']) as $key) {
                    $value = self::text($source->{$key} ?? null);
                    if ($value !== null && ! ($definition['fields'][$key][1] === 'number' && (float) $value === 0.0)) {
                        $data[$section][$key] = $value;
                    }
                }
            }
            $data['trabajo'] = $work->get($row->id_historial, collect())->map(fn ($w) => array_filter([
                'lugar' => self::text($w->lugar), 'tipo_trabajo' => self::text($w->tipo_trabajo), 'tiempo' => self::text($w->tiempo), 'cond_especiales' => self::text($w->cond_especiales),
            ]))->filter()->values()->all();

            return [
                'folio' => trim($row->id_historial), 'clasificacion' => self::text($row->clasificacion_exa), 'puesto' => self::text($row->puesto_realizar),
                'fecha' => self::date($row->fecha_exp), 'nombre' => self::text($row->nom_empleado), 'numero' => self::text($row->id_empleados_empresa),
                'empresa' => self::text($row->nom_empresa), 'medico' => self::text($row->nom_dr), 'proximo' => self::date($alerts->get($row->id_historial)),
                'data' => array_filter($data),
            ];
        })->filter(fn ($row) => $row['folio'] !== '')->values()->all();

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'clinica-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode(['source' => 'sisad', 'type' => 'clinica', 'generated_at' => now()->toIso8601String(), 'exams' => $exams,
            'companies' => array_map(fn ($r) => (array) $r, $db->select('SELECT id_empresa, nom_empresa, razon_social, tipo_empresa, calle, numero_ext, numero_int, colonia, ciudad, estado, telefono FROM bd_clinica.catalogo_empresas'))],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));

        $this->info(count($exams).' historiales clínicos exportados a: '.$path);
        $this->warn('El archivo trae datos médicos: bórralo en cuanto termines la importación.');

        return self::SUCCESS;
    }

    private static function date(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' || str_starts_with($value, '0000') ? null : substr($value, 0, 10);
    }

    private static function text(mixed $value): ?string
    {
        $value = trim(preg_replace('/\s+/', ' ', (string) $value));

        return in_array($value, ['', '.', '-', '0000-00-00'], true) ? null : $value;
    }
}
