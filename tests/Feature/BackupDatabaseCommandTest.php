<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class BackupDatabaseCommandTest extends TestCase
{
    public function test_backup_runs_mysqldump_without_password_in_the_command_and_keeps_the_newest(): void
    {
        $dir = sys_get_temp_dir().'/respaldo-prueba-'.uniqid();
        config(['database.default' => 'mysql', 'database.connections.mysql' => ['driver' => 'mysql', 'host' => 'db', 'port' => 3306, 'database' => 'clf', 'username' => 'u', 'password' => 'p$ss']]);
        File::ensureDirectoryExists($dir);
        foreach (['20260101-000000', '20260102-000000', '20260103-000000'] as $stamp) {
            File::put("$dir/clf-$stamp.sql.gz", 'viejo');
        }
        Process::fake(function ($process) {
            preg_match('/> ["\x27]([^"\x27]+)["\x27]$/', $process->command[2], $m);
            File::put($m[1], str_repeat('x', 2048));

            return Process::result();
        });

        $this->artisan('app:backup-database', ['--dir' => $dir, '--keep' => 2])->assertSuccessful();

        Process::assertRan(fn ($process) => str_contains($process->command[2], 'mysqldump') && ! str_contains($process->command[2], 'p$ss')
            && $process->environment['MYSQL_PWD'] === 'p$ss');
        $files = collect(File::glob("$dir/clf-*.sql.gz"))->map(fn ($f) => basename($f))->values();
        $this->assertCount(2, $files);
        $this->assertContains('clf-20260103-000000.sql.gz', $files);
        File::deleteDirectory($dir);
    }

    public function test_failed_dump_stops_with_an_error(): void
    {
        config(['database.default' => 'mysql', 'database.connections.mysql' => ['driver' => 'mysql', 'host' => 'db', 'port' => 3306, 'database' => 'clf', 'username' => 'u', 'password' => 'p']]);
        Process::fake(fn () => Process::result(errorOutput: 'Access denied', exitCode: 2));

        $this->artisan('app:backup-database', ['--dir' => sys_get_temp_dir().'/respaldo-falla-'.uniqid()])->assertFailed();
    }
}
