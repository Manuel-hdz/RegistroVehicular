<?php

namespace App\Services;

use App\Models\DetectorFailure;
use App\Models\ItService;
use App\Models\Project;
use App\Support\XlsxFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/** Carga inicial del Excel "Dashboard Sistemas": hojas Registro, Detectores y Avance de procesos. */
class SystemsWorkbookImport
{
    private XlsxFile $file;

    /** @return array{servicios: int, detectores: int, procesos: int} */
    public function import(string $path, int $userId): array
    {
        $this->file = new XlsxFile($path);

        return DB::transaction(fn () => [
            'servicios' => $this->services($userId),
            'detectores' => $this->detectors($userId),
            'procesos' => $this->processes($userId),
        ]);
    }

    private function services(int $userId): int
    {
        // Los folios apartados sin nada capturado no se cargan.
        $rows = array_filter($this->file->table('Registro', 'ID'), fn ($row) => preg_match('/^REG-\d+$/', $row['ID'])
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
        foreach ($this->file->table('Detectores', 'Serie') as $n => $row) {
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
        foreach ($this->file->table('Avance de procesos', 'Departamento') as $row) {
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
