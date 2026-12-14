<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/** Copia a una carpeta fuera del proyecto los archivos privados (fotos, firmas, documentos) que aún no estén respaldados. Nunca borra. */
class BackupFiles extends Command
{
    protected $signature = 'app:backup-files {--dir= : Carpeta de respaldo (fuera de la carpeta pública)}';

    protected $description = 'Respalda storage/app/private copiando solo archivos nuevos o cambiados';

    public function handle(): int
    {
        $source = storage_path('app/private');
        $dir = rtrim($this->option('dir') ?: dirname(base_path()).'/respaldos-archivos', '/');
        File::ensureDirectoryExists($dir, 0700);
        $copied = 0;
        $total = 0;
        foreach (File::exists($source) ? File::allFiles($source) : [] as $file) {
            $total++;
            $target = $dir.'/'.str_replace('\\', '/', $file->getRelativePathname());
            if (File::exists($target) && File::size($target) === $file->getSize()) {
                continue;
            }
            File::ensureDirectoryExists(dirname($target), 0700);
            File::copy($file->getPathname(), $target);
            $copied++;
        }
        $this->info("Respaldo de archivos: {$copied} nuevos de {$total} en {$dir}");

        return self::SUCCESS;
    }
}
