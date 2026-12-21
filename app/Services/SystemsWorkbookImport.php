<?php

namespace App\Services;

use App\Models\DetectorFailure;
use App\Models\ItService;
use App\Models\Project;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/** Carga inicial del Excel "Dashboard Sistemas": hojas Registro, Detectores y Avance de procesos. */
class SystemsWorkbookImport
{
    private ZipArchive $zip;

    private array $strings = [];

    /** @return array{servicios: int, detectores: int, procesos: int} */
    public function import(string $path, int $userId): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('El servidor no tiene activa la extensión zip de PHP.');
        }
        $this->zip = new ZipArchive;
        if ($this->zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('El archivo no es un Excel .xlsx válido.');
        }
        foreach ($this->xml('xl/sharedStrings.xml')->si as $si) {
            $this->strings[] = implode('', array_map('strval', $si->xpath('.//*[local-name()="t"]')));
        }

        return DB::transaction(fn () => [
            'servicios' => $this->services($userId),
            'detectores' => $this->detectors($userId),
            'procesos' => $this->processes($userId),
        ]);
    }

    private function services(int $userId): int
    {
        // Los folios apartados sin nada capturado no se cargan.
        $rows = array_filter($this->rows('Registro', 'ID'), fn ($row) => preg_match('/^REG-\d+$/', $row['ID'])
            && (filled($row['Falla / solicitud'] ?? '') || filled($row['Categoria'] ?? '')));
        $undated = array_column(array_filter($rows, fn ($row) => $this->date($row['Fecha'] ?? null) === null), 'ID');
        if ($undated !== []) {
            throw new RuntimeException('Falta la fecha en la hoja Registro: '.implode(', ', $undated).'. Complétala en el Excel y vuelve a cargarlo.');
        }

        $count = 0;
        foreach ($rows as $n => $row) {
            $category = $this->option(ItService::CATEGORIES, $row['Categoria'] ?? '', "Registro, fila {$n}, categoría");
            $service = new ItService([
                'reported_on' => $this->date($row['Fecha']),
                'cost_center' => $this->option(ItService::COST_CENTERS, $row['Centro de costo'] ?? '', "Registro, fila {$n}, centro de costo"),
                'category' => $category,
                'type' => $this->text($row['Tipo'] ?? '', 60),
                'asset' => $this->text($row['Equipo / activo'] ?? '', 120),
                'request' => $this->text($row['Falla / solicitud'] ?? '', 255) ?? 'Sin descripción',
                'modality' => blank($row['Modalidad'] ?? '') ? ItService::defaultModality($category)
                    : $this->option(ItService::MODALITIES, $row['Modalidad'], "Registro, fila {$n}, modalidad"),
                'action' => $this->text($row['Reparacion / accion'] ?? '', 5000),
                'status' => $this->option(ItService::STATUSES, $row['Estado'] ?? '', "Registro, fila {$n}, estado"),
                'closed_on' => $this->date($row['Fecha cierre'] ?? null),
                'responsible' => $this->text($row['Responsable'] ?? '', 120),
                'evidence' => $this->text($row['Evidencia / bloqueo'] ?? '', 5000),
                'user_id' => $userId,
            ]);
            $service->id = (int) substr($row['ID'], 4); // conserva el folio
            $service->save();
            $count++;
        }

        return $count;
    }

    private function detectors(int $userId): int
    {
        $count = 0;
        foreach ($this->rows('Detectores', 'Serie') as $n => $row) {
            if (blank($row['Serie'] ?? '') || blank($row['Falla'] ?? '')) {
                continue;
            }
            DetectorFailure::create([
                'failed_on' => $this->date($row['Fecha'] ?? null) ?? throw new RuntimeException("Detectores, fila {$n}: falta la fecha."),
                'serial' => mb_strtoupper($this->text($row['Serie'], 40)),
                'failure' => $this->option(DetectorFailure::FAILURES, $row['Falla'], "Detectores, fila {$n}, falla"),
                'repair' => $this->text($row['Reparación'] ?? '', 255),
                'status' => $this->option(DetectorFailure::STATUSES, $row['Estado'] ?? '', "Detectores, fila {$n}, estado"),
                'closed_on' => $this->date($row['Fecha de cierre'] ?? null),
                'cost_center' => $this->option(DetectorFailure::COST_CENTERS, $row['Centro de costo'] ?? '', "Detectores, fila {$n}, centro de costo"),
                'user_id' => $userId,
            ]);
            $count++;
        }

        return $count;
    }

    /** El avance de procesos entra como un proyecto más; si ya existe, no se toca. */
    private function processes(int $userId): int
    {
        $project = Project::firstOrCreate(['name' => 'Documentación de procesos'], ['unit' => 'procesos', 'status' => Project::ACTIVE,
            'description' => 'Procesos documentados contra los que se estima que tiene cada departamento.', 'user_id' => $userId]);
        if (! $project->wasRecentlyCreated) {
            return 0;
        }

        $count = 0;
        foreach ($this->rows('Avance de procesos', 'Departamento') as $row) {
            if (blank($row['Departamento'] ?? '') || ! is_numeric($row['Universo estimado'] ?? null)) {
                break; // termina la tabla: siguen las notas
            }
            if ($row['Departamento'] === 'Avance general') {
                break;
            }
            $project->items()->create(['name' => $this->text($row['Departamento'], 120),
                'done' => (int) ($row['Documentados'] ?? 0), 'total' => (int) $row['Universo estimado']]);
            $count++;
        }

        return $count;
    }

    /** Filas de la hoja como [número de fila => [encabezado => valor]]; el encabezado es la fila que contiene $key. */
    private function rows(string $sheet, string $key): array
    {
        $headers = null;
        $rows = [];
        foreach ($this->xml($this->sheetPath($sheet))->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $value = match ((string) $c['t']) {
                    's' => $this->strings[(int) $c->v] ?? '',
                    'inlineStr' => (string) $c->is->t,
                    default => (string) $c->v,
                };
                $cells[preg_replace('/\d/', '', (string) $c['r'])] = trim($value);
            }
            if ($headers === null) {
                $headers = in_array($key, $cells, true) ? $cells : null;

                continue;
            }
            $values = [];
            foreach ($headers as $column => $header) {
                // Detectores tiene al lado un resumen con encabezados repetidos: gana la primera columna.
                $values[$header] ??= $cells[$column] ?? '';
            }
            $rows[(int) $row['r']] = $values;
        }

        return $headers === null ? throw new RuntimeException("La hoja {$sheet} no tiene la columna {$key}.") : $rows;
    }

    private function sheetPath(string $name): string
    {
        foreach ($this->xml('xl/workbook.xml')->sheets->sheet as $sheet) {
            if ((string) $sheet['name'] !== $name) {
                continue;
            }
            $id = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            foreach ($this->xml('xl/_rels/workbook.xml.rels')->Relationship as $relation) {
                if ((string) $relation['Id'] === $id) {
                    return 'xl/'.preg_replace('#^/?(xl/)?#', '', (string) $relation['Target']);
                }
            }
        }
        throw new RuntimeException("El archivo no tiene la hoja {$name}.");
    }

    private function xml(string $entry): \SimpleXMLElement
    {
        $stat = $this->zip->statName($entry);
        if ($stat === false || $stat['size'] > 20 * 1024 * 1024) {
            throw new RuntimeException('El archivo no tiene el formato esperado.');
        }
        $xml = simplexml_load_string($this->zip->getFromName($entry), options: LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        return $xml ?: throw new RuntimeException('El archivo no tiene el formato esperado.');
    }

    /** La opción del catálogo que corresponde, sin importar acentos ni mayúsculas ("San Martin" es "San Martín"). */
    private function option(array $options, string $value, string $where): string
    {
        $plain = fn (string $text) => Str::lower(Str::ascii(trim($text)));
        foreach ($options as $option) {
            if ($plain($option) === $plain($value)) {
                return $option;
            }
        }
        throw new RuntimeException("{$where}: valor no reconocido \"{$value}\".");
    }

    private function date(?string $serial): ?string
    {
        return is_numeric($serial) && $serial > 0 ? Carbon::create(1899, 12, 30)->addDays((int) $serial)->toDateString() : null;
    }

    private function text(string $value, int $max): ?string
    {
        return $value === '' ? null : mb_substr($value, 0, $max);
    }
}
