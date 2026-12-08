<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Corre en una PC de la red interna. Solo lee bd_compras de SISAD: todos los proveedores
 * (con la fecha de su último pedido) y los pedidos de los últimos años con sus partidas.
 * Deja un JSON para cargarlo en Hostinger con sisad:importar-compras.
 */
class SisadExportPurchasing extends Command
{
    protected $signature = 'sisad:exportar-compras
        {--output= : Ruta del archivo JSON a generar}
        {--anios= : Años de pedidos (por omisión config sisad.purchasing.history_years)}';

    protected $description = 'Exporta proveedores y pedidos de SISAD a un archivo JSON';

    public function handle(): int
    {
        $db = DB::connection('sisad');
        $years = (int) ($this->option('anios') ?: config('sisad.purchasing.history_years', 2));
        $since = now()->subYears($years)->toDateString();

        $lastOrders = collect($db->select('SELECT proveedores_rfc AS rfc, MAX(fecha) AS ultimo FROM bd_compras.pedido GROUP BY proveedores_rfc'))
            ->mapWithKeys(fn ($row) => [self::key($row->rfc) => $row->ultimo]);

        $suppliers = collect($db->select('SELECT * FROM bd_compras.proveedores'))->map(fn ($row) => [
            'rfc' => self::text($row->rfc),
            'id_prov' => self::text($row->id_prov ?? null),
            'razon_social' => self::text($row->razon_social ?? null),
            'calle' => self::text($row->calle ?? null),
            'numero_ext' => self::text($row->numero_ext ?? null),
            'numero_int' => self::text($row->numero_int ?? null),
            'colonia' => self::text($row->colonia ?? null),
            'cp' => self::text($row->cp ?? null),
            'ciudad' => self::text($row->ciudad ?? null),
            'estado' => self::text($row->estado ?? null),
            'telefono' => self::text($row->telefono ?? null),
            'telefono2' => self::text($row->telefono2 ?? null),
            'correo' => self::text($row->correo ?? null),
            'correo2' => self::text($row->correo2 ?? null),
            'contacto' => self::text($row->contacto ?? null),
            'mat_servicio' => self::text($row->mat_servicio ?? null),
            'relevancia' => self::text($row->relevancia ?? null),
            'observaciones' => self::text($row->observaciones ?? null),
            'ultimo_pedido' => $lastOrders[self::key($row->rfc)] ?? null,
        ])->values()->all();

        $orders = collect($db->select('SELECT * FROM bd_compras.pedido WHERE fecha >= ? ORDER BY fecha, id_pedido', [$since]))
            ->keyBy(fn ($row) => trim((string) $row->id_pedido));

        $items = collect();
        foreach ($orders->keys()->chunk(500) as $chunk) {
            $placeholders = implode(',', array_fill(0, $chunk->count(), '?'));
            $items = $items->merge($db->select(
                "SELECT * FROM bd_compras.detalles_pedido WHERE pedido_id_pedido IN ({$placeholders})",
                $chunk->values()->all()
            ));
        }
        $items = $items->groupBy(fn ($row) => trim((string) $row->pedido_id_pedido));

        $records = $orders->map(fn ($row, $folio) => [
            'folio' => $folio,
            'rfc' => self::text($row->proveedores_rfc),
            'requisicion' => self::text($row->requisiciones_id_requisicion ?? null),
            'fecha' => $row->fecha,
            'cond_entrega' => self::text($row->cond_entrega ?? null),
            'cond_pago' => self::text($row->cond_pago ?? null),
            'plazo_entrega' => self::text($row->plazo_entrega ?? null),
            'subtotal' => $row->subtotal,
            'iva' => $row->iva,
            'pctje_descto' => $row->pctje_descto,
            'total' => $row->total,
            'tipo_moneda' => self::text($row->tipo_moneda ?? null),
            'solicitor' => self::text($row->solicitor ?? null),
            'revisor' => self::text($row->revisor ?? null),
            'autorizador' => self::text($row->autorizador ?? null),
            'comentarios' => self::text($row->comentarios ?? null),
            'via_pedido' => self::text($row->via_pedido ?? null),
            'fecha_entrega' => $row->fecha_entrega ?? null,
            'fecha_pago' => $row->fecha_pago ?? null,
            'estado' => self::text($row->estado ?? null),
            'depto_solicitor' => self::text($row->depto_solicitor ?? null),
            'forma_pago' => self::text($row->forma_pago ?? null),
            'partidas' => ($items[$folio] ?? collect())->map(fn ($item) => [
                'partida' => $item->partida,
                'unidad' => self::text($item->unidad ?? null),
                'cantidad' => $item->cantidad,
                'descripcion' => self::text($item->descripcion ?? null),
                'equipo' => self::text($item->equipo ?? null),
                'precio_unitario' => $item->precio_unitario,
                'importe' => $item->importe,
                'estado' => $item->estado,
                'id_control_costos' => self::text($item->id_control_costos ?? null),
                'id_cuentas' => self::text($item->id_cuentas ?? null),
                'id_subcuentas' => self::text($item->id_subcuentas ?? null),
                'cantidad_real' => $item->cantidad_real ?? null,
                'partida_requisicion' => $item->partida_requisicion ?? null,
            ])->values()->all(),
        ])->values()->all();

        $path = $this->option('output') ?: config('sisad.export_path').DIRECTORY_SEPARATOR.'compras-'.now()->format('Ymd-His').'.json';
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        file_put_contents($path, json_encode([
            'source' => 'sisad',
            'type' => 'compras',
            'generated_at' => now()->toIso8601String(),
            'since' => $since,
            'suppliers' => $suppliers,
            'orders' => $records,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR));

        $this->info(count($suppliers).' proveedores y '.count($records).' pedidos exportados a: '.$path);

        return self::SUCCESS;
    }

    public static function key(?string $rfc): string
    {
        return strtoupper(preg_replace('/\s+/', '', (string) $rfc) ?? '');
    }

    private static function text(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
