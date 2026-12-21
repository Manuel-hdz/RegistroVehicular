<?php

namespace App\Services;

use App\Models\Commitment;
use App\Models\CommitmentMinute;
use App\Models\CommitmentNote;
use App\Support\XlsxFile;
use DOMElement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/** Concentrado_compromisos.xlsx: carga diaria por folio y descarga con lo capturado en el sistema. */
class CommitmentWorkbook
{
    private const SHEET = 'Compromisos';

    /** Campo => inicio del encabezado (algunos cambian cada semana: "Notas de esta semana (desde…)"). */
    private const COLUMNS = ['code' => 'id', 'department' => 'departamento', 'unit' => 'unidad', 'status' => 'semaforo', 'title' => 'actividad',
        'responsible' => 'responsable', 'due_text' => 'fecha o', 'description' => 'descripcion', 'week_notes' => 'notas', 'evidence' => 'referencias',
        'previous_due' => 'fecha previa'];

    private const TEXTS = ['department', 'unit', 'title', 'responsible', 'due_text', 'description', 'week_notes', 'evidence', 'previous_due'];

    private const LIMITS = ['code' => 12, 'department' => 60, 'unit' => 150, 'title' => 500, 'responsible' => 500];

    private const MONTHS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    /** @return array{cut: string, rows: array<string, array>, minutes: array<string, array>} */
    public function read(string $path): array
    {
        $file = new XlsxFile($path);
        $cells = $file->cells(self::SHEET);
        [$start, $columns] = $this->header($cells);

        $cut = null;
        $rows = [];
        foreach ($cells as $n => $row) {
            if ($n < $start) {
                $cut ??= $this->date(implode(' ', $row));

                continue;
            }
            $code = mb_strtoupper($row[$columns['code']] ?? '');
            if ($n === $start || ! preg_match('/^A(\d+)$/', $code, $number)) {
                continue;
            }
            if (isset($rows[$code])) {
                throw new RuntimeException("El folio {$code} está repetido (fila {$n}).");
            }
            $data = ['code' => $code, 'number' => (int) $number[1]];
            foreach (self::TEXTS as $field) {
                $value = $row[$columns[$field] ?? ''] ?? null;
                $data[$field] = $value !== null && isset(self::LIMITS[$field]) ? mb_substr($value, 0, self::LIMITS[$field]) : $value;
            }
            $data['status'] = $this->status($row[$columns['status']] ?? '') ?? throw new RuntimeException("Folio {$code} (fila {$n}): el semáforo debe ser Rojo, Amarillo o Verde.");
            if (blank($data['title']) || blank($data['department'])) {
                throw new RuntimeException("Folio {$code} (fila {$n}): falta la actividad o el departamento.");
            }
            $data['unit'] ??= 'Por confirmar';
            $rows[$code] = $data;
        }
        if ($rows === []) {
            throw new RuntimeException('La hoja Compromisos no tiene folios.');
        }

        return ['cut' => $cut ?? throw new RuntimeException('La hoja Compromisos no dice la fecha de corte.'), 'rows' => $rows, 'minutes' => $this->minutes($file)];
    }

    /** Lo que cambiaría al cargar el archivo, sin guardar nada. */
    public function compare(array $book): array
    {
        $current = Commitment::get()->keyBy('code');
        $diff = ['new' => [], 'updated' => [], 'closed' => [], 'reopened' => [], 'conflicts' => [], 'kept' => [],
            'missing' => $current->keys()->diff(array_keys($book['rows']))->values()->all(),
            'unknown' => array_values(array_unique(array_diff(array_column($book['rows'], 'department'), array_keys(Commitment::DEPARTMENTS))))];

        foreach ($book['rows'] as $code => $row) {
            $old = $current[$code] ?? null;
            if (! $old) {
                $diff['new'][$code] = $row;

                continue;
            }
            $status = $this->merge($old, $row['status']);
            if ($status !== $old->status) {
                $diff[$status === Commitment::DONE ? 'closed' : 'reopened'][$code] = $row + ['from' => $old->status];
            } elseif ($old->status !== $row['status']) {
                // Lo cambiaron aquí. Si el Excel también lo movió, hay que revisarlo; si no, solo va atrasado.
                $diff[$old->sheet_status !== $row['status'] ? 'conflicts' : 'kept'][$code] = $row + ['system' => $old->status];
            }
            if ($old->sheet_status !== $row['status'] || $status !== $old->status || $old->only(self::TEXTS) !== array_intersect_key($row, array_flip(self::TEXTS))) {
                $diff['updated'][$code] = $row;
            }
        }

        return $diff;
    }

    /** Guarda el archivo: agrega folios nuevos y actualiza los existentes. No borra ni pisa lo capturado en el sistema. */
    public function apply(array $book): array
    {
        return DB::transaction(function () use ($book) {
            $current = Commitment::lockForUpdate()->get()->keyBy('code');
            $last = CommitmentMinute::max('meeting_on');
            if ($current->isNotEmpty() && $last && $book['cut'] < substr($last, 0, 10)) {
                throw new RuntimeException('El archivo es anterior al último cargado ('.Carbon::parse($last)->format('d/m/Y').').');
            }
            $diff = $this->compare($book);

            $values = [];
            foreach ($diff['new'] + $diff['updated'] as $code => $row) {
                $old = $current[$code] ?? null;
                $status = $old ? $this->merge($old, $row['status']) : $row['status'];
                $values[] = ['status' => $status, 'sheet_status' => $row['status'],
                    'opened_on' => $old ? $old->opened_on?->toDateString() : ($current->isEmpty() ? null : $book['cut']),
                    // En la primera carga no se sabe cuándo se cerró cada uno.
                    'closed_on' => match (true) {
                        $status !== Commitment::DONE => null,
                        $old?->status === Commitment::DONE => $old->closed_on?->toDateString(),
                        default => $current->isEmpty() ? null : $book['cut'],
                    },
                    'created_at' => $old->created_at ?? now(), 'updated_at' => now()] + $row;
            }
            foreach (array_chunk($values, 100) as $chunk) {
                // Consulta directa: la bitácora no debe copiar los textos de cada compromiso.
                DB::table('commitments')->upsert($chunk, ['code'], [...self::TEXTS, 'status', 'sheet_status', 'closed_on', 'updated_at']);
            }

            $minutes = array_map(fn ($minute, $date) => ['meeting_on' => $date, 'title' => $minute['title'], 'lines' => json_encode($minute['lines'], JSON_UNESCAPED_UNICODE),
                'codes' => json_encode($minute['codes']), 'created_at' => now(), 'updated_at' => now()], $book['minutes'], array_keys($book['minutes']));
            foreach (array_chunk($minutes, 50) as $chunk) {
                DB::table('commitment_minutes')->upsert($chunk, ['meeting_on'], ['title', 'lines', 'codes', 'updated_at']);
            }
            foreach ($book['minutes'] as $date => $minute) {
                DB::table('commitments')->whereIn('code', $minute['codes'])->whereNull('opened_on')->update(['opened_on' => $date]);
            }

            $ids = [];
            foreach (CommitmentNote::where('in_sheet', false)->join('commitments', 'commitments.id', '=', 'commitment_notes.commitment_id')->get(['commitment_notes.id', 'commitments.code']) as $note) {
                $row = $book['rows'][$note->code] ?? [];
                if (str_contains(($row['description'] ?? '').($row['week_notes'] ?? ''), $note->mark())) {
                    $ids[] = $note->id;
                }
            }
            DB::table('commitment_notes')->whereIn('id', $ids)->update(['in_sheet' => true]);

            return $diff;
        });
    }

    /** Escribe en la copia del Excel el semáforo del sistema y los avances que aún no tiene. */
    public function export(string $path): void
    {
        $file = new XlsxFile($path, 0);
        [$start, $columns] = $this->header($file->cells(self::SHEET));
        $commitments = Commitment::with(['notes' => fn ($q) => $q->reorder('id')->where('in_sheet', false), 'notes.user:id,name'])->get()->keyBy('code');

        $entry = $file->path(self::SHEET);
        $sheet = $file->xml($entry);
        foreach ($sheet->getElementsByTagNameNS(XlsxFile::NS, 'row') as $row) {
            if ((int) $row->getAttribute('r') <= $start) {
                continue;
            }
            $cells = [];
            foreach ($row->childNodes as $cell) {
                if ($cell instanceof DOMElement) {
                    $cells[preg_replace('/\d/', '', $cell->getAttribute('r'))] = $cell;
                }
            }
            $commitment = isset($cells[$columns['code']]) ? $commitments[mb_strtoupper(trim($file->value($cells[$columns['code']])))] ?? null : null;
            if (! $commitment) {
                continue;
            }
            if ($this->status($file->value($cells[$columns['status']])) !== $commitment->status) {
                $this->write($cells[$columns['status']], $commitment->status);
            }
            if ($commitment->notes->isNotEmpty() && isset($columns['week_notes'])) {
                $cell = $cells[$columns['week_notes']] ?? $this->insert($row, $cells, $columns['week_notes']);
                $notes = $commitment->notes->map(fn (CommitmentNote $n) => '['.$n->created_at->locale('es')->isoFormat('D MMM').', '.($n->user?->name ?? 'Sistema').'] '.$n->note.' '.$n->mark());
                // Límite de Excel por celda: 32,767 caracteres. Se conservan los avances más recientes.
                $this->write($cell, mb_substr(trim($file->value($cell)."\n".$notes->implode("\n")), -32000));
            }
        }
        $file->replace($entry, $sheet);

        // Que Excel recalcule Resumen y gráficas al abrirlo.
        $book = $file->xml('xl/workbook.xml');
        $calc = $book->getElementsByTagNameNS(XlsxFile::NS, 'calcPr')->item(0);
        if (! $calc) {
            $after = $book->getElementsByTagNameNS(XlsxFile::NS, 'definedNames')->item(0) ?? $book->getElementsByTagNameNS(XlsxFile::NS, 'sheets')->item(0);
            $calc = $after->parentNode->insertBefore($this->element($after, 'calcPr'), $after->nextSibling);
        }
        $calc->setAttribute('fullCalcOnLoad', '1');
        $file->replace('xl/workbook.xml', $book);
        $file->save();
    }

    /** Semáforo que queda: manda el Excel solo si nadie lo cambió en el sistema desde la última carga. */
    private function merge(Commitment $old, string $sheet): string
    {
        return $old->status === $old->sheet_status ? $sheet : $old->status;
    }

    /** @return array{0: int, 1: array<string, string>} fila del encabezado y columna de cada campo */
    private function header(array $cells): array
    {
        foreach ($cells as $n => $row) {
            if ($this->plain(reset($row)) !== 'id') {
                continue;
            }
            $columns = [];
            foreach (self::COLUMNS as $field => $prefix) {
                foreach ($row as $column => $header) {
                    if (str_starts_with($this->plain($header), $prefix)) {
                        $columns[$field] = $column;
                        break;
                    }
                }
            }
            if ($missing = array_diff(['department', 'unit', 'status', 'title', 'description', 'week_notes'], array_keys($columns))) {
                throw new RuntimeException('A la hoja Compromisos le faltan columnas: '.implode(', ', array_map(fn ($f) => self::COLUMNS[$f], $missing)).'.');
            }

            return [$n, $columns];
        }
        throw new RuntimeException('La hoja Compromisos no tiene la columna ID.');
    }

    /** Hojas "Actualización…" por fecha de reunión: textos y folios incorporados. */
    private function minutes(XlsxFile $file): array
    {
        $minutes = [];
        foreach ($file->sheets() as $name) {
            if (! str_starts_with($this->plain($name), 'actualizacion')) {
                continue;
            }
            $cells = $file->cells($name);
            $title = $cells[1]['A'] ?? '';
            if (! $date = $this->date($title)) {
                continue;
            }
            $lines = $codes = [];
            foreach (array_slice($cells, 1, null, true) as $row) {
                $first = $row['A'] ?? '';
                if (preg_match('/^A\d+$/', $first)) {
                    $codes[] = $first;
                } elseif (count($row) === 1 && $first !== '') {
                    $lines[] = ['h' => mb_strlen($first) <= 80 && ! preg_match('/[.:;]$/u', $first), 't' => $first];
                }
            }
            $minutes[$date] = ['title' => mb_substr($title, 0, 255), 'lines' => $lines, 'codes' => $codes];
        }

        return $minutes;
    }

    /** Primera fecha en español del texto: "21 diciembre 2026", "9 y 10 de diciembre de 2026" (la última del rango). */
    private function date(string $text): ?string
    {
        return preg_match('/(\d{1,2})\s+(?:de\s+)?('.implode('|', self::MONTHS).')\s+(?:de\s+)?(\d{4})/u', mb_strtolower($text), $m)
            && checkdate($month = array_search($m[2], self::MONTHS, true) + 1, (int) $m[1], (int) $m[3])
            ? sprintf('%04d-%02d-%02d', $m[3], $month, $m[1]) : null;
    }

    private function status(string $value): ?string
    {
        return collect(Commitment::STATUSES)->first(fn ($status) => $this->plain($status) === $this->plain($value));
    }

    private function plain(string $text): string
    {
        return Str::lower(Str::ascii(trim($text)));
    }

    private function write(DOMElement $cell, string $text): void
    {
        while ($cell->firstChild) {
            $cell->removeChild($cell->firstChild);
        }
        $cell->setAttribute('t', 'inlineStr');
        $t = $cell->appendChild($this->element($cell, 'is'))->appendChild($this->element($cell, 't'));
        $t->setAttribute('xml:space', 'preserve');
        $t->appendChild($cell->ownerDocument->createTextNode($text));
    }

    private function insert(DOMElement $row, array $cells, string $column): DOMElement
    {
        $next = null;
        foreach ($cells as $name => $cell) {
            if ([strlen($name), $name] > [strlen($column), $column]) {
                $next = $cell;
                break;
            }
        }
        $cell = $this->element($row, 'c');
        $cell->setAttribute('r', $column.$row->getAttribute('r'));

        return $row->insertBefore($cell, $next);
    }

    /** Elemento con el mismo prefijo que usa la hoja (ChatGPT escribe "x:", Excel ninguno). */
    private function element(DOMElement $like, string $name): DOMElement
    {
        return $like->ownerDocument->createElementNS(XlsxFile::NS, ($like->prefix ? $like->prefix.':' : '').$name);
    }
}
