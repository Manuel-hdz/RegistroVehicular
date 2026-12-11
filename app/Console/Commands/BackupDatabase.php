<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/** Respaldo comprimido de la base principal con mysqldump; lo usa el despliegue antes de migrar. */
class BackupDatabase extends Command
{
    protected $signature = 'app:backup-database {--dir= : Carpeta de respaldos (fuera de la carpeta pública)} {--keep=15 : Cuántos respaldos conservar}';

    protected $description = 'Respalda la base de datos principal (mysqldump | gzip) y borra los respaldos más viejos';

    public function handle(): int
    {
        $db = config('database.connections.'.config('database.default'));
        if (! in_array($db['driver'] ?? '', ['mysql', 'mariadb'], true)) {
            $this->error('Solo respalda MySQL/MariaDB.');

            return self::FAILURE;
        }
        $dir = rtrim($this->option('dir') ?: dirname(base_path()).'/respaldos-bd', '/');
        File::ensureDirectoryExists($dir, 0700);
        $file = $dir.'/'.$db['database'].'-'.now()->format('Ymd-His').'.sql.gz';

        // La contraseña va por MYSQL_PWD para que no aparezca en la lista de procesos.
        $dump = sprintf('set -o pipefail; mysqldump --single-transaction --quick --no-tablespaces --routines -h %s -P %s -u %s %s | gzip > %s',
            escapeshellarg($db['host']), escapeshellarg((string) $db['port']), escapeshellarg($db['username']), escapeshellarg($db['database']), escapeshellarg($file));
        $result = Process::env(['MYSQL_PWD' => (string) $db['password']])->timeout(900)->run(['bash', '-c', $dump]);
        if (! $result->successful() || ! File::exists($file) || File::size($file) < 1024) {
            File::delete($file);
            $this->error('Falló el respaldo: '.trim($result->errorOutput()));

            return self::FAILURE;
        }

        collect(File::glob($dir.'/'.$db['database'].'-*.sql.gz'))->sort()->reverse()->slice((int) $this->option('keep'))->each(fn ($old) => File::delete($old));
        $this->info('Respaldo: '.$file.' ('.number_format(File::size($file) / 1048576, 1).' MB)');

        return self::SUCCESS;
    }
}
