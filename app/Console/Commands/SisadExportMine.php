<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Corre en una PC de la red interna. Solo lee bd_desarrollo de SISAD: avance de obra con voladura, barrenación y explosivos. JSON para sisad:importar-desarrollo. */
class SisadExportMine extends Command
{
    protected $signature = 'sisad:exportar-desarrollo {--output= : Ruta del archivo JSON a generar}';

    protected $description = 'Exporta el avance de obra de desarrollo de SISAD a un archivo JSON';

    public function handle(): int
    {
        $db = DB::connection('sisad');
        $rows = fn (string $sql) => array_map(fn ($r) => (array) $r, $db->select($sql));
        $data = [
            'source' => 'sisad', 'type' => 'desarrollo', 'generated_at' => now()->toIso8601String(),
            // Voladura y barrenación pueden traer más de un renglón por avance: se suman disparos, barrenos y anclas.
            'advances' => $rows('SELECT b.id_bitacora AS id, b.fecha_registro AS fecha, b.machote, b.avance, b.observaciones, cl.nom_cliente AS cliente, u.area, u.bloque, u.obra,
                v.turno AS turno_voladura, v.disparos, v.longitud, j.turno AS turno_jumbo, j.barrenos, j.anclas
                FROM bd_desarrollo.bitacora_avance b
                LEFT JOIN bd_desarrollo.catalogo_ubicaciones u ON u.id_ubicacion = b.catalogo_ubicaciones_id_ubicacion
                LEFT JOIN bd_desarrollo.catalogo_clientes cl ON cl.id_cliente = u.catalogo_clientes_id_cliente
                LEFT JOIN (SELECT bitacora_avance_id_bitacora AS id, MIN(turno) AS turno, SUM(disparos) AS disparos, MAX(long_barreno_carg) AS longitud
                    FROM bd_desarrollo.voladuras GROUP BY bitacora_avance_id_bitacora) v ON v.id = b.id_bitacora
                LEFT JOIN (SELECT bitacora_avance_id_bitacora AS id, MIN(turno) AS turno, SUM(barrenos_dados) AS barrenos, SUM(anclas) AS anclas
                    FROM bd_desarrollo.barrenacion_jumbo GROUP BY bitacora_avance_id_bitacora) j ON j.id = b.id_bitacora'),
            'explosives' => $rows('SELECT e.bitacora_avance_id_bitacora AS avance, c.nombre, c.medida, SUM(e.cantidad) AS cantidad
                FROM bd_desarrollo.explosivos_empleados e JOIN bd_desarrollo.catalogo_explosivos c ON c.id_explosivos = e.catalogo_explosivos_id_explosivos
                WHERE e.cantidad > 0 GROUP BY e.bitacora_avance_id_bitacora, c.nombre, c.medida'),
        ];

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'desarrollo-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
        $this->info(count($data['advances']).' avances y '.count($data['explosives']).' consumos de explosivo exportados a: '.$path);

        return self::SUCCESS;
    }
}
