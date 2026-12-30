<?php

namespace Tests\Feature;

use App\Models\Personnel;
use App\Models\PersonnelDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PersonnelDocumentTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, array $actions): User
    {
        return User::create([
            'name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => 'recursos humanos', 'active' => true, 'module_actions' => ['rrhh' => $actions],
        ]);
    }

    public function test_upload_view_and_delete_documents(): void
    {
        Storage::fake('local');
        $person = Personnel::create(['employee_number' => '88', 'first_name' => 'Ana', 'last_name' => 'Ruiz', 'active' => true]);
        $other = Personnel::create(['employee_number' => '89', 'first_name' => 'Otro', 'last_name' => 'Ruiz', 'active' => true]);
        $hr = $this->user('rrhh', ['ver', 'personal']);
        $viewer = $this->user('consulta', ['ver']);

        $this->actingAs($hr)->post(route('personnel.documents.store', $person), [
            'type' => 'ine', 'files' => [UploadedFile::fake()->create('ine-frente.pdf', 100, 'application/pdf'), UploadedFile::fake()->image('ine-reverso.jpg')],
        ])->assertRedirect();
        $this->actingAs($hr)->post(route('personnel.documents.store', $person), ['type' => 'ine', 'files' => [UploadedFile::fake()->create('virus.exe', 10)]])->assertSessionHasErrors('files.0');
        $this->actingAs($hr)->post(route('personnel.documents.store', $person), ['type' => 'nada', 'files' => [UploadedFile::fake()->image('x.jpg')]])->assertSessionHasErrors('type');
        $this->actingAs($viewer)->post(route('personnel.documents.store', $person), ['type' => 'rfc', 'files' => [UploadedFile::fake()->image('x.jpg')]])->assertForbidden();

        $docs = $person->documents()->get();
        $this->assertCount(2, $docs);
        Storage::disk('local')->assertExists($docs[0]->path);

        $this->actingAs($viewer)->get(route('personnel.index', ['personnel_id' => $person->id]))->assertOk()
            ->assertSee('Documentos del expediente (1 de 17)')->assertSee('ine-frente.pdf')->assertDontSee('Subir');
        $this->actingAs($viewer)->get(route('personnel.documents.show', [$person, $docs[0]]))->assertOk();
        $this->actingAs($viewer)->get(route('personnel.documents.show', [$other, $docs[0]]))->assertNotFound();
        $this->actingAs($viewer)->delete(route('personnel.documents.destroy', [$person, $docs[0]]))->assertForbidden();

        $this->actingAs($hr)->delete(route('personnel.documents.destroy', [$person, $docs[0]]))->assertRedirect();
        Storage::disk('local')->assertMissing($docs[0]->path);
        $this->assertSame(1, PersonnelDocument::count());
    }

    public function test_missing_fields_and_documents_are_collapsible(): void
    {
        $person = Personnel::create(['employee_number' => '91', 'first_name' => 'Luz', 'last_name' => 'Gil', 'active' => true]);
        $hr = $this->user('rrhh', ['ver', 'personal']);
        $page = route('personnel.index', ['personnel_id' => $person->id]);
        $open = '/<details class="pf-fold"\s+open\s*>/';

        $html = $this->actingAs($hr)->get($page)->assertOk()->assertSee('<li>CURP</li>', false)->getContent();
        $this->assertMatchesRegularExpression('/Falta capturar \d+ datos/', $html);
        $this->assertDoesNotMatchRegularExpression($open, $html);

        // Tras guardar o si el archivo se rechaza, la lista queda abierta.
        $html = $this->followingRedirects()->patch(route('personnel.documents.not-applicable', [$person, 'licencia']))->assertOk()->getContent();
        $this->assertMatchesRegularExpression($open, $html);
        $html = $this->from($page)->followingRedirects()->post(route('personnel.documents.store', $person), ['type' => 'ine', 'files' => [UploadedFile::fake()->create('virus.exe', 10)]])->assertOk()->getContent();
        $this->assertMatchesRegularExpression($open, $html);
    }

    public function test_not_applicable_dates_and_files_backup(): void
    {
        Storage::fake('local');
        $person = Personnel::create(['employee_number' => '90', 'first_name' => 'Eva', 'last_name' => 'Paz', 'active' => true, 'induction_date' => '2026-09-21']);
        \App\Models\MedicalExam::create(['folio' => 'HIS0926001', 'exam_type' => 'ingreso', 'personnel_id' => $person->id, 'full_name' => 'Eva Paz', 'examined_on' => '2026-09-10']);
        $hr = $this->user('rrhh', ['ver', 'personal']);

        $this->actingAs($hr)->patch(route('personnel.documents.not-applicable', [$person, 'infonavit_fonacot']))->assertRedirect();
        $this->actingAs($hr)->patch(route('personnel.documents.not-applicable', [$person, 'otros']))->assertNotFound();
        $this->assertSame(['infonavit_fonacot'], $person->fresh()->documents_not_applicable);
        $this->actingAs($hr)->get(route('personnel.index', ['personnel_id' => $person->id]))->assertOk()
            ->assertSee('Documentos del expediente (1 de 17)')->assertSee('Quitar N/A')->assertSee('21/09/2026')->assertSee('10/09/2026');
        $this->actingAs($hr)->patch(route('personnel.documents.not-applicable', [$person, 'infonavit_fonacot']))->assertRedirect();
        $this->assertSame([], $person->fresh()->documents_not_applicable);

        $person->update(['overall_size' => '46', 'safety_boot_size' => '27', 'birth_date' => now()->subYears(30)->subDay()->toDateString(), 'documents_not_applicable' => ['licencia']]);
        $person->documents()->create(['type' => 'curp', 'original_name' => 'curp.pdf', 'path' => 'x/curp.pdf']);
        $sheet = $this->actingAs($this->user('consulta', ['ver']))->get(route('personnel.file-sheet', $person))->assertOk()
            ->assertSee('Edad: 30 años')->assertSee('Tallas Ov: 46')->assertSee('Casquillo: 27')->assertSee('21/09/2026')->assertSee('10/09/2026')->getContent();
        $this->assertMatchesRegularExpression('/CURP<\/span>\s*<span class="box">X</', $sheet);
        $this->assertMatchesRegularExpression('/Licencia vigente \(si aplica\)<\/span>\s*<span class="box">N\/A</', $sheet);

        $dir = sys_get_temp_dir().'/respaldo-archivos-'.uniqid();
        $src = storage_path('app/private/zz-prueba-respaldo');
        \Illuminate\Support\Facades\File::ensureDirectoryExists($src);
        file_put_contents($src.'/a.txt', 'uno');
        try {
            $this->artisan('app:backup-files', ['--dir' => $dir])->assertSuccessful();
            $this->assertSame('uno', file_get_contents($dir.'/zz-prueba-respaldo/a.txt'));
            unlink($src.'/a.txt');
            $this->artisan('app:backup-files', ['--dir' => $dir])->assertSuccessful();
            $this->assertFileExists($dir.'/zz-prueba-respaldo/a.txt');
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($src);
            \Illuminate\Support\Facades\File::deleteDirectory($dir);
        }
    }
}
