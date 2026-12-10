<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Corre en una PC de la red interna. Solo lee bd_sistemas de SISAD: catálogo de consumibles y su bitácora. JSON para sisad:importar-consumibles. */
class SisadExportItConsumables extends Command
{
    protected $signature = 'sisad:exportar-consumibles {--output= : Ruta del archivo JSON a generar}';

    protected $description = 'Exporta los consumibles de Sistemas de SISAD a un archivo JSON';

    public function handle(): int
    {
        $db = DB::connection('sisad');
        $data = [
            'source' => 'sisad', 'type' => 'consumibles', 'generated_at' => now()->toIso8601String(),
            'consumables' => array_map(fn ($r) => (array) $r, $db->select('SELECT id_consumibles AS id, descripcion, tipo, color, impresora, cantidad FROM bd_sistemas.consumibles')),
            'movements' => array_map(fn ($r) => (array) $r, $db->select("SELECT id_bitacoraCons AS id, id_consumibles AS consumible, fecha, tipo, departamento, empleado, cantidad
                FROM bd_sistemas.bitacora_consumibles WHERE cantidad > 0 AND fecha > '1990-01-01'")),
        ];

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'consumibles-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));
        $this->info(count($data['consumables']).' consumibles y '.count($data['movements']).' movimientos exportados a: '.$path);

        return self::SUCCESS;
    }
}
