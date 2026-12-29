<?php

namespace App\Console\Commands;

use App\Models\Personnel;
use App\Models\PersonnelDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Carga expedientes escaneados desde una carpeta con manifiesto.json:
 * [{"numero": 1, "curp": "...", "foto": "1/foto.jpg", "documentos": [{"tipo": "ine", "archivo": "1/1_INE.pdf"}]}]
 * Se puede repetir: lo que ya está en el expediente (mismo tipo y contenido) no se vuelve a guardar.
 */
class ImportPersonnelFiles extends Command
{
    private const MIMES = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    protected $signature = 'expedientes:importar
        {carpeta : Carpeta con manifiesto.json y los archivos}
        {--aplicar : Guarda los cambios. Sin esta opción solo es una simulación}';

    protected $description = 'Carga documentos y fotografía al expediente del personal activo, por número de empleado y CURP';

    public function handle(): int
    {
        $base = realpath((string) $this->argument('carpeta'));
        $people = $base ? json_decode((string) @file_get_contents($base.'/manifiesto.json'), true) : null;
        if (! is_array($people)) {
            $this->error('No se encontró un manifiesto.json válido en la carpeta.');

            return self::FAILURE;
        }

        $apply = (bool) $this->option('aplicar');
        $done = ['personas' => 0, 'documentos' => 0, 'fotos' => 0, 'ya estaban' => 0];
        $skipped = $failed = 0;

        foreach ($people as $row) {
            $number = (string) ($row['numero'] ?? '');
            $matches = Personnel::where('employee_number', $number)->get();
            $person = $matches->first();
            $curp = fn ($value) => mb_strtoupper(trim((string) $value));
            $reason = match (true) {
                $number === '' || ! $person => 'no existe en Personal',
                $matches->count() > 1 => 'el número está repetido en Personal',
                ! $person->active => 'está dado de baja',
                $curp($person->curp) === '' || $curp($person->curp) !== $curp($row['curp'] ?? '') => 'la CURP no coincide',
                default => null,
            };
            if ($reason) {
                $this->warn("Omitido {$number}: {$reason}");
                $skipped++;

                continue;
            }
            $done['personas']++;

            // Contenido que ya tiene el expediente, por tipo.
            $existing = $person->documents()->get()
                ->filter(fn (PersonnelDocument $d) => Storage::disk('local')->exists($d->path))
                ->mapWithKeys(fn (PersonnelDocument $d) => [$d->type.hash_file('sha256', Storage::disk('local')->path($d->path)) => true])->all();

            foreach ($row['documentos'] ?? [] as $item) {
                $type = (string) ($item['tipo'] ?? '');
                $file = $this->file($base, (string) ($item['archivo'] ?? ''));
                if (! $file || ! array_key_exists($type, PersonnelDocument::TYPES)) {
                    $this->error("No se cargó {$number}: ".($item['archivo'] ?? '(sin archivo)'));
                    $failed++;

                    continue;
                }
                $key = $type.hash_file('sha256', $file['path']);
                if (isset($existing[$key])) {
                    $done['ya estaban']++;

                    continue;
                }
                $existing[$key] = true;
                if ($apply) {
                    $path = $this->store('personnel/documents/'.$person->id, $file);
                    $person->documents()->create(['type' => $type, 'original_name' => mb_substr(basename($file['path']), 0, 255), 'path' => $path]);
                }
                $done['documentos']++;
            }

            // La fotografía que ya tenga el trabajador no se reemplaza.
            if (! empty($row['foto']) && ! $person->photoFile()) {
                $photo = $this->file($base, (string) $row['foto']);
                if (! $photo || $photo['extension'] === 'pdf') {
                    $this->error("No se cargó la foto de {$number}: {$row['foto']}");
                    $failed++;

                    continue;
                }
                if ($apply) {
                    $person->update(['photo_path' => $this->store('personnel/photos', $photo)]);
                }
                $done['fotos']++;
            }
        }

        foreach ($done as $label => $total) {
            $this->line(ucfirst($label).": {$total}");
        }
        $this->line("Personas omitidas: {$skipped}");
        $this->line("Archivos con error: {$failed}");
        $apply ? $this->info('Carga terminada.') : $this->comment('Simulación: no se guardó nada. Repite con --aplicar para cargarlos.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** Archivo dentro de la carpeta, de un tipo permitido por su contenido y de hasta 10 MB; si no, null. */
    private function file(string $base, string $relative): ?array
    {
        $path = $relative === '' ? false : realpath($base.'/'.$relative);
        if (! $path || ! is_file($path) || ! str_starts_with($path, $base.DIRECTORY_SEPARATOR) || filesize($path) > 10240 * 1024) {
            return null;
        }
        $extension = self::MIMES[mime_content_type($path)] ?? null;

        return $extension ? ['path' => $path, 'extension' => $extension] : null;
    }

    private function store(string $folder, array $file): string
    {
        $path = $folder.'/'.Str::random(40).'.'.$file['extension'];
        $stream = fopen($file['path'], 'rb');
        try {
            if (! $stream || ! Storage::disk('local')->put($path, $stream)) {
                throw new \RuntimeException('No se pudo guardar '.basename($file['path']).'. Revisa el espacio en disco y repite la carga.');
            }
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return $path;
    }
}
