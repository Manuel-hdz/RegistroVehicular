<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Corre en una PC de la red interna. Solo lee bd_mantenimiento de SISAD: despachos (salidas) de la bitácora de aceite,
 * la de aceite de mina y la de gasolina. Las entradas a tanque e inventarios no se exportan. JSON para sisad:importar-combustible.
 */
class SisadExportFluids extends Command
{
    protected $signature = 'sisad:exportar-combustible {--output= : Ruta del archivo JSON a generar}';

    protected $description = 'Exporta los despachos de combustible y lubricantes de SISAD a un archivo JSON';

    public function handle(): int
    {
        $db = DB::connection('sisad');
        $rows = [];
        foreach (['ACE' => ['bitacora_aceite', 'catalogo_aceites'], 'ACM' => ['bitacora_aceite_mina', 'catalogo_aceites_mina']] as $prefix => [$log, $catalog]) {
            $products = collect($db->select("SELECT id_aceite, nom_aceite FROM bd_mantenimiento.$catalog"))->pluck('nom_aceite', 'id_aceite');
            foreach ($db->select("SELECT * FROM bd_mantenimiento.$log WHERE tipo_mov = 'S'") as $r) {
                $rows[] = [
                    'id' => $prefix.$r->id_bitacora, 'equipo' => self::text($r->equipos_id_equipo ?: $r->equipo),
                    'producto' => self::text($products[$r->catalogo_aceites_id_aceite] ?? null) ?? 'SIN NOMBRE',
                    'fecha' => self::date($r->fecha), 'turno' => self::text($r->turno), 'litros' => (float) $r->cantidad,
                    'lectura' => isset($r->odometro_horometro) && (float) $r->odometro_horometro > 0 ? (float) $r->odometro_horometro : null,
                    'costo_litro' => null, 'vale' => null, 'responsable' => self::text($r->supervisor_mtto), 'rfc' => null,
                    'notas' => self::text($r->comentarios ?? null),
                ];
            }
        }
        foreach ($db->select('SELECT * FROM bd_mantenimiento.bitacora_gasolina') as $r) {
            $rows[] = [
                'id' => trim($r->id_bitacora_gasolina), 'equipo' => self::text($r->equipos_id_equipo), 'producto' => 'GASOLINA',
                'fecha' => self::date($r->fecha), 'turno' => null, 'litros' => (float) $r->cantidad,
                'lectura' => (float) $r->odometro > 1 ? (float) $r->odometro : null, 'costo_litro' => (float) $r->costo_litro ?: null,
                'vale' => self::text($r->no_vale), 'responsable' => null, 'rfc' => self::text($r->responsable), 'notas' => null,
            ];
        }
        $rows = array_values(array_filter($rows, fn ($r) => $r['fecha'] && $r['litros'] > 0));

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'combustible-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode(['source' => 'sisad', 'type' => 'combustible', 'generated_at' => now()->toIso8601String(), 'dispenses' => $rows],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
        $this->info(count($rows).' despachos exportados a: '.$path);

        return self::SUCCESS;
    }

    private static function date(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' || str_starts_with($value, '0000') || $value < '1990-01-01' ? null : substr($value, 0, 10);
    }

    private static function text(?string $value): ?string
    {
        $value = trim((string) $value);

        return in_array(strtoupper($value), ['', 'NA', 'N/A', 'N/D', 'ND', '-'], true) ? null : $value;
    }
}
