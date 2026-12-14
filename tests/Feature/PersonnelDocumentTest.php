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
            ->assertSee('Documentos del expediente (1 de 15)')->assertSee('ine-frente.pdf')->assertDontSee('Subir');
        $this->actingAs($viewer)->get(route('personnel.documents.show', [$person, $docs[0]]))->assertOk();
        $this->actingAs($viewer)->get(route('personnel.documents.show', [$other, $docs[0]]))->assertNotFound();
        $this->actingAs($viewer)->delete(route('personnel.documents.destroy', [$person, $docs[0]]))->assertForbidden();

        $this->actingAs($hr)->delete(route('personnel.documents.destroy', [$person, $docs[0]]))->assertRedirect();
        Storage::disk('local')->assertMissing($docs[0]->path);
        $this->assertSame(1, PersonnelDocument::count());
    }
}
