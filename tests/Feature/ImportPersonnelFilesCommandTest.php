<?php

namespace Tests\Feature;

use App\Models\Personnel;
use App\Models\PersonnelDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportPersonnelFilesCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->dir = sys_get_temp_dir().'/expedientes-'.uniqid();
        File::ensureDirectoryExists($this->dir.'/lote');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function person(string $number, array $extra = []): Personnel
    {
        return Personnel::create($extra + ['employee_number' => $number, 'first_name' => 'Ana', 'last_name' => 'Ruiz', 'curp' => 'CURP'.$number, 'active' => true]);
    }

    private function manifest(array $rows): void
    {
        file_put_contents($this->dir.'/lote/manifiesto.json', json_encode($rows));
    }

    public function test_it_simulates_loads_and_can_be_repeated(): void
    {
        $person = $this->person('10', ['curp' => 'curp10 ']);
        file_put_contents($this->dir.'/lote/10_INE.pdf', "%PDF-1.4\nuno");
        file_put_contents($this->dir.'/lote/10_RFC.pdf', "%PDF-1.4\ndos");
        file_put_contents($this->dir.'/lote/10_Foto.jpg', UploadedFile::fake()->image('f.jpg')->getContent());
        $this->manifest([['numero' => 10, 'curp' => 'CURP10', 'foto' => '10_Foto.jpg', 'documentos' => [
            ['tipo' => 'ine', 'archivo' => '10_INE.pdf'], ['tipo' => 'rfc', 'archivo' => '10_RFC.pdf'],
        ]]]);

        $this->artisan('expedientes:importar', ['carpeta' => $this->dir.'/lote'])->expectsOutputToContain('Simulación')->assertSuccessful();
        $this->assertSame(0, PersonnelDocument::count());
        $this->assertNull($person->fresh()->photo_path);
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->artisan('expedientes:importar', ['carpeta' => $this->dir.'/lote', '--aplicar' => true])->assertSuccessful();
        $this->artisan('expedientes:importar', ['carpeta' => $this->dir.'/lote', '--aplicar' => true])->expectsOutputToContain('Ya estaban: 2')->assertSuccessful();

        $docs = $person->documents()->orderBy('type')->get();
        $this->assertSame(['ine', 'rfc'], $docs->pluck('type')->all());
        $this->assertSame('10_INE.pdf', $docs[0]->original_name);
        $this->assertSame("%PDF-1.4\nuno", Storage::disk('local')->get($docs[0]->path));
        $this->assertNotNull($person->fresh()->photoFile());
        $this->assertCount(3, Storage::disk('local')->allFiles());
    }

    public function test_it_skips_people_that_do_not_match_and_keeps_the_current_photo(): void
    {
        $this->person('20', ['active' => false]);
        $this->person('21', ['curp' => 'OTRA']);
        $this->person('22', ['curp' => null]);
        Storage::disk('local')->put('personnel/photos/actual.jpg', 'actual');
        $withPhoto = $this->person('23', ['photo_path' => 'personnel/photos/actual.jpg']);
        file_put_contents($this->dir.'/lote/a.pdf', "%PDF-1.4\nuno");
        file_put_contents($this->dir.'/lote/f.jpg', UploadedFile::fake()->image('f.jpg')->getContent());
        $this->manifest(array_map(fn ($n) => ['numero' => $n, 'curp' => $n === 22 ? '' : 'CURP'.$n, 'foto' => 'f.jpg', 'documentos' => [['tipo' => 'ine', 'archivo' => 'a.pdf']]], [20, 21, 22, 23, 24]));

        $this->artisan('expedientes:importar', ['carpeta' => $this->dir.'/lote', '--aplicar' => true])
            ->expectsOutputToContain('Omitido 20: está dado de baja')
            ->expectsOutputToContain('Omitido 21: la CURP no coincide')
            ->expectsOutputToContain('Omitido 22: la CURP no coincide')
            ->expectsOutputToContain('Omitido 24: no existe en Personal')
            ->assertSuccessful();

        $this->assertSame([$withPhoto->id], PersonnelDocument::pluck('personnel_id')->all());
        $this->assertSame('personnel/photos/actual.jpg', $withPhoto->fresh()->photo_path);
    }

    public function test_it_rejects_bad_files_and_a_missing_manifest(): void
    {
        $this->person('30');
        file_put_contents($this->dir.'/fuera.pdf', "%PDF-1.4\nfuera");
        file_put_contents($this->dir.'/lote/falso.pdf', 'no es un pdf');
        file_put_contents($this->dir.'/lote/bien.pdf', "%PDF-1.4\nbien");
        $this->manifest([['numero' => 30, 'curp' => 'CURP30', 'documentos' => [
            ['tipo' => 'ine', 'archivo' => '../fuera.pdf'], ['tipo' => 'ine', 'archivo' => 'falso.pdf'],
            ['tipo' => 'nada', 'archivo' => 'bien.pdf'], ['tipo' => 'ine', 'archivo' => 'bien.pdf'],
        ]]]);

        $this->artisan('expedientes:importar', ['carpeta' => $this->dir.'/lote', '--aplicar' => true])
            ->expectsOutputToContain('Archivos con error: 3')->assertFailed();
        $this->assertSame(['bien.pdf'], PersonnelDocument::pluck('original_name')->all());

        $this->artisan('expedientes:importar', ['carpeta' => $this->dir])->assertFailed();
    }
}
