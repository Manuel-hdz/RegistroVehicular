<?php

namespace App\Services\Payroll;

use App\Support\XlsxFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Lee el «Listado de la nómina tabular» que Microsip exporta a Excel. Nada se guarda.
 * Las columnas de conceptos terminan en (P) percepción, (R) retención u (O) informativa; las que no llevan marca las agregó alguien a mano y se ignoran.
 */
class MicrosipListing
{
    private const MONTHS = ['ene' => 1, 'feb' => 2, 'mar' => 3, 'abr' => 4, 'may' => 5, 'jun' => 6, 'jul' => 7, 'ago' => 8, 'sep' => 9, 'oct' => 10, 'nov' => 11, 'dic' => 12];

    /**
     * Un libro suele traer varias semanas: toma la hoja cuya fecha sea una de $dates y, si hay varias, la que tiene sueldo diario.
     *
     * @param  array<int, string>  $dates  fechas AAAA-MM-DD que corresponden a la nómina
     * @return array{date: ?string, sheet: string, full: bool, unbalanced: int, rows: array<int, array<string, mixed>>}
     */
    public function read(string $path, array $dates): array
    {
        $file = new XlsxFile($path);
        $found = [];
        foreach ($file->sheets() as $sheet) {
            if ($listing = $this->sheet($file->cells($sheet))) {
                $found[] = ['sheet' => $sheet] + $listing;
            }
        }
        if (! $found) {
            throw new RuntimeException('El archivo no trae el listado tabular de Microsip: falta la columna «Empleado» o las de conceptos con (P) y (R).');
        }
        $match = collect($found)->filter(fn ($l) => in_array($l['date'], $dates, true))->sortByDesc('full')->first();
        if (! $match && count($found) === 1 && $found[0]['date'] === null) {
            $match = $found[0];
        }

        return $match ?? throw new RuntimeException('El archivo no trae esta nómina. Trae la del '
            .(collect($found)->pluck('date')->filter()->unique()->map(fn ($d) => Carbon::parse($d)->format('d/m/Y'))->implode(', ') ?: 'periodo sin fecha').'.');
    }

    /** @param array<int, array<string, string>> $cells */
    private function sheet(array $cells): ?array
    {
        $date = null;
        $columns = null;
        $rows = [];
        $unbalanced = 0;
        foreach ($cells as $row) {
            if ($columns === null) {
                $columns = $this->columns($row);
                foreach ($columns === null ? $row : [] as $text) {
                    if (preg_match('/del\s+(\d{1,2})\/([a-z]{3})[a-z]*\.?\/(\d{4})/i', $text, $m) && isset(self::MONTHS[strtolower($m[2])])) {
                        $date = sprintf('%04d-%02d-%02d', $m[3], self::MONTHS[strtolower($m[2])], $m[1]);
                    }
                }

                continue;
            }
            $name = trim($row[$columns['name']] ?? '');
            $number = fn (?string $column) => $column !== null && is_numeric($row[$column] ?? null) ? round((float) $row[$column], 2) : 0.0;
            if ($name === '' || is_numeric($name) || preg_match('/^(sub)?total/i', $name) || ! array_filter($row, 'is_numeric')) {
                continue;
            }
            $concepts = [];
            foreach ($columns['concepts'] as $column => [$label, $kind]) {
                $concepts[] = ['name' => $label, 'kind' => $kind, 'amount' => $number($column)];
            }
            $full = isset($columns['daily'], $columns['gross'], $columns['deductions']);
            $gross = $full ? $number($columns['gross']) : null;
            $deductions = $full ? $number($columns['deductions']) : null;
            if ($full) {
                $sum = fn (string $kind) => array_sum(array_column(array_filter($concepts, fn ($c) => $c['kind'] === $kind), 'amount'));
                $unbalanced += (int) (abs($sum('percepcion') - $gross) > 0.05 || abs($sum('deduccion') - $deductions) > 0.05);
            }
            $rows[] = ['name' => $name, 'daily' => $full ? $number($columns['daily']) : null, 'gross' => $gross, 'deductions' => $deductions,
                'net' => $full ? round($gross - $deductions, 2) : (isset($columns['net']) ? $number($columns['net']) : null), 'concepts' => $concepts];
        }

        return $rows ? ['date' => $date, 'full' => $rows[0]['daily'] !== null, 'unbalanced' => $unbalanced, 'rows' => $rows] : null;
    }

    /** Columnas del encabezado, o null si la fila no lo es. Si un título se repite gana el primero. */
    private function columns(array $row): ?array
    {
        $titles = ['empleado' => 'name', 'sueldo diario' => 'daily', 'percepciones' => 'gross', 'retenciones' => 'deductions', 'pago microsip' => 'net', 'pago en efectivo' => 'net'];
        $columns = ['concepts' => []];
        foreach ($row as $column => $text) {
            $title = Str::squish($text);
            $key = Str::lower(Str::ascii($title));
            if (preg_match('/^(.+?)\s*\(([pr])\)$/i', $title, $m)) {
                $columns['concepts'][$column] = [$m[1], strtolower($m[2]) === 'p' ? 'percepcion' : 'deduccion'];
            } elseif (isset($titles[$key])) {
                $columns[$titles[$key]] ??= $column;
            }
        }

        return isset($columns['name']) && $columns['concepts'] ? $columns : null;
    }
}
