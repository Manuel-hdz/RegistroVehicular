<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Corre en una PC de la red interna. Solo lee bd_laboratorio de SISAD: muestras de concreto y sus rupturas. JSON para sisad:importar-laboratorio. */
class SisadExportLab extends Command
{
    protected $signature = 'sisad:exportar-laboratorio {--output= : Ruta del archivo JSON a generar}';

    protected $description = 'Exporta las muestras y pruebas de resistencia de SISAD a un archivo JSON';

    public function handle(): int
    {
        $db = DB::connection('sisad');
        $rows = fn (string $sql) => array_map(fn ($r) => (array) $r, $db->select($sql));
        $data = [
            'source' => 'sisad', 'type' => 'laboratorio', 'generated_at' => now()->toIso8601String(),
            'samples' => $rows('SELECT m.id_muestra AS id, p.id_prueba_calidad AS prueba, m.mezclas_id_mezcla AS mezcla, m.tipo_prueba AS tipo, m.codigo_localizacion AS ubicacion,
                m.num_muestra AS numero, m.fecha_colado AS colado, m.revenimiento, m.fprimac_proyecto AS fc, m.diametro
                FROM bd_laboratorio.muestras m LEFT JOIN bd_laboratorio.prueba_calidad p ON p.muestras_id_muestra = m.id_muestra'),
            'breaks' => $rows('SELECT prueba_calidad_id_prueba_calidad AS prueba, edad, fecha_ruptura AS fecha, carga_ruptura AS carga, observaciones FROM bd_laboratorio.detalle_prueba_calidad'),
        ];

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'laboratorio-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
        $this->info(count($data['samples']).' muestras y '.count($data['breaks']).' rupturas exportadas a: '.$path);

        return self::SUCCESS;
    }
}
