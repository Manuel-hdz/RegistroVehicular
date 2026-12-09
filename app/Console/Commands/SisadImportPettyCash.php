<?php

namespace App\Console\Commands;

use App\Models\PettyCashFund;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Corre en Hostinger por SSH. Carga la caja chica de SISAD como fondos cerrados (historial).
 * Sin --aplicar solo muestra lo que haría. Se puede repetir: un fondo de SISAD ya cargado
 * solo se vuelve a cargar si cambió su número de movimientos.
 */
class SisadImportPettyCash extends Command
{
    protected $signature = 'sisad:importar-caja-chica
        {archivo : Archivo JSON generado por sisad:exportar-caja-chica}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Carga el historial de caja chica de SISAD';

    public function handle(): int
    {
        $path = $this->argument('archivo');
        if (! is_file($path)) {
            $this->error('No se encontró el archivo: '.$path);

            return self::FAILURE;
        }

        try {
            $payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            $this->error('El archivo no es un JSON válido: '.$exception->getMessage());

            return self::FAILURE;
        }

        if (($payload['source'] ?? null) !== 'sisad' || ($payload['type'] ?? null) !== 'caja-chica'
            || ! is_array($payload['funds'] ?? null) || ! is_array($payload['movements'] ?? null)) {
            $this->error('El archivo no es una exportación de caja chica de SISAD.');

            return self::FAILURE;
        }

        $apply = (bool) $this->option('aplicar');
        $movementsByFund = collect($payload['movements'])->groupBy('caja');
        $summary = ['nuevo' => 0, 'actualizado' => 0, 'sin cambios' => 0, 'omitido' => 0];
        $openMovements = 0;

        $run = function () use ($payload, $movementsByFund, $apply, &$summary, &$openMovements) {
            foreach ($payload['funds'] as $fundRecord) {
                $code = Str::limit(trim((string) ($fundRecord['caja'] ?? '')), 20, '');
                $records = $movementsByFund->get($fundRecord['caja'] ?? '', collect());
                $dates = $records->pluck('fecha')->filter(fn ($date) => $date && ! str_starts_with((string) $date, '0000'))->sort()->values();
                if ($code === '' || $dates->isEmpty()) {
                    $summary['omitido']++;

                    continue;
                }

                $existing = PettyCashFund::where('code', $code)->first();
                if ($existing && $existing->legacy_source !== 'sisad') {
                    // Un fondo creado en este sistema con el mismo código: no se toca.
                    $summary['omitido']++;

                    continue;
                }
                if ($existing && $existing->movements()->count() === $records->count()) {
                    $summary['sin cambios']++;

                    continue;
                }

                $movements = [];
                $used = [];
                foreach ($records->values() as $index => $record) {
                    $number = (int) ($record['movimiento'] ?? 0) ?: $index + 1;
                    while (isset($used[$number])) {
                        $number++;
                    }
                    $used[$number] = true;
                    $settled = (int) ($record['estado'] ?? 0) === 1;
                    $openMovements += $settled ? 0 : 1;
                    $date = $record['fecha'] && ! str_starts_with((string) $record['fecha'], '0000') ? substr($record['fecha'], 0, 10) : $dates->first();

                    $movements[] = [
                        'number' => $number,
                        'given_on' => $date,
                        'responsible' => Str::limit($record['responsable'] ?? 'Sin responsable', 120, ''),
                        'department' => isset($record['departamento']) ? Str::limit($record['departamento'], 60, '') : null,
                        'description' => Str::limit($record['descripcion'] ?? 'Sin concepto', 255, ''),
                        'amount_given' => round((float) ($record['cant_entregada'] ?? 0), 2),
                        'amount_spent' => $record['total_gastos'] === null ? null : round((float) $record['total_gastos'], 2),
                        'amount_returned' => $record['diferencia'] === null ? null : round((float) $record['diferencia'], 2),
                        'invoice_reference' => isset($record['factura']) ? Str::limit($record['factura'], 120, '') : null,
                        'status' => $settled ? 'settled' : 'open',
                        'settled_on' => $settled ? $date : null,
                    ];
                }

                if ($apply) {
                    $fund = $existing ?? new PettyCashFund(['code' => $code, 'legacy_source' => 'sisad']);
                    $fund->fill([
                        'name' => 'Caja chica SISAD '.$code,
                        'budget' => $fundRecord['presupuesto'] === null ? null : round((float) $fundRecord['presupuesto'], 2),
                        'opened_on' => substr($dates->first(), 0, 10),
                        'closed_on' => substr($dates->last(), 0, 10),
                        'status' => 'closed',
                    ])->save();
                    $fund->movements()->delete();
                    $fund->movements()->createMany($movements);
                }
                $summary[$existing ? 'actualizado' : 'nuevo']++;
            }
        };

        $apply ? DB::transaction($run) : $run();

        $this->table(['Nuevos', 'Actualizados', 'Sin cambios', 'Omitidos'], [array_values($summary)]);
        $this->line('Movimientos de SISAD que quedaron sin comprobar: '.$openMovements);
        $this->line('Los fondos de SISAD se cargan como cerrados (historial). Sus entregas sin comprobar se pueden comprobar desde el fondo.');

        $apply
            ? $this->info('Cambios guardados.')
            : $this->comment('Simulación: no se guardó nada. Repite con --aplicar para cargar la caja chica.');

        return self::SUCCESS;
    }
}
