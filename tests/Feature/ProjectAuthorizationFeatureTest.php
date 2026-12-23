<?php

namespace Tests\Feature;

use App\Mail\ProjectAuthorizationMail;
use App\Models\Project;
use App\Models\ProjectAuthorization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ProjectAuthorizationFeatureTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private User $it;

    protected function setUp(): void
    {
        parent::setUp();
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('Requiere la extensión zip de PHP.');
        }
        Storage::fake('local');
        Mail::fake();
        $this->it = User::create(['name' => 'It', 'username' => 'sistemas1', 'password' => 'secret', 'role' => 'admin', 'department' => 'sistemas', 'active' => true]);
    }

    private function form(array $replace = []): UploadedFile
    {
        $v = $replace + ['Concepto:' => 'Suscripción de prueba', 'Justificación:' => 'Agilizar minutas <b>y</b> correos'];
        $rows = [['Folio:', 'SIS-AUT-____', 'Fecha:', '23/12/2026'], ['1. Datos del solicitante'], ['Nombre:', 'Ana Ruiz', 'Correo:', 'ana@example.com'],
            ['2. Qué se solicita'], ['Concepto:', $v['Concepto:']], ['Costo total:', '$375.00 USD'], ['3. Para qué se solicita'], ['Justificación:', $v['Justificación:']],
            ['4. Resolución'], ['Dictamen:', '☐ Autorizado']];
        $xml = implode('', array_map(fn ($row) => '<w:tr>'.implode('', array_map(
            fn ($c) => '<w:tc><w:p><w:pPr><w:tabs><w:tab/></w:tabs></w:pPr><w:r><w:t>'.htmlspecialchars($c).'</w:t></w:r></w:p></w:tc>', $row)).'</w:tr>', $rows));
        $zip = new ZipArchive;
        $zip->open($path = tempnam(sys_get_temp_dir(), 'docx'), ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:tbl>'.$xml.'</w:tbl></w:body></w:document>');
        $zip->close();

        return new UploadedFile($path, 'formato.docx', null, null, true);
    }

    private function upload(array $replace = []): ProjectAuthorization
    {
        $this->actingAs($this->it)->post(route('projects.format.store'), ['format' => $this->form($replace), 'approver_email' => 'direccion@example.com'])->assertSessionHasNoErrors();

        return ProjectAuthorization::latest('id')->firstOrFail();
    }

    public function test_format_creates_the_project_and_the_approver_signs_without_an_account(): void
    {
        $a = $this->upload();
        $project = $a->project;
        $this->assertSame(['Suscripción de prueba', 'Ana Ruiz', 'Agilizar minutas <b>y</b> correos', Project::PENDING], [$project->name, $project->responsible, $project->description, $project->status]);
        $this->assertSame('SIS-AUT-0001', $a->folio());
        $this->assertNull($a->field('Dictamen'));
        Mail::assertSent(ProjectAuthorizationMail::class, fn ($m) => $m->hasTo('direccion@example.com') && str_contains($m->render(), $a->sign_token));
        $this->get(route('projects.show', $project))->assertOk()->assertSee('Pendiente de firma')->assertDontSee($a->sign_token);
        $this->put(route('projects.update', $project), ['name' => $project->name, 'status' => 'En curso'])->assertSessionHasErrors('status');
        $this->get(route('projects.authorizations.format', [$project, $a]))->assertOk();

        auth()->logout();
        $this->get(route('projects.authorize', 'otro'))->assertNotFound();
        $this->get(route('projects.authorize', $a->sign_token))->assertOk()->assertSee('$375.00 USD')->assertSee('&lt;b&gt;', false)->assertSee('Firmar y enviar');
        $sign = ['decision' => 'Autorizado', 'signer_name' => 'Luis Vega', 'signature' => self::PNG];
        $this->post(route('projects.authorize.store', $a->sign_token), ['decision' => 'Autorizado con cambios'] + $sign)->assertSessionHasErrors('observations');
        $this->post(route('projects.authorize.store', $a->sign_token), ['signature' => 'x'] + $sign)->assertSessionHasErrors('signature');
        $this->post(route('projects.authorize.store', $a->sign_token), $sign)->assertSessionHasNoErrors();
        $this->assertSame(Project::ACTIVE, $project->fresh()->status);
        Mail::assertSent(ProjectAuthorizationMail::class, fn ($m) => $m->hasTo('ana@example.com') && count($m->attachments()) === 1 && str_contains($m->render(), 'Luis Vega'));

        // El enlace ya solo muestra el documento; no se puede cambiar la resolución.
        $this->post(route('projects.authorize.store', $a->sign_token), ['decision' => 'No autorizado', 'observations' => 'x'] + $sign);
        $this->assertSame('Autorizado', $a->fresh()->decision);
        $this->assertCount(1, Storage::disk('local')->files('projects/signatures'));
        $this->get(route('projects.authorize', $a->sign_token))->assertOk()->assertSee('Luis Vega')->assertDontSee('Firmar y enviar');
        $this->actingAs($this->it)->post(route('projects.authorizations.resend', [$project, $a]), ['approver_email' => 'otro@example.com']);
        $this->assertSame('direccion@example.com', $a->fresh()->approver_email);
    }

    public function test_rejected_project_accepts_a_corrected_format_and_resend_replaces_the_link(): void
    {
        $a = $this->upload();
        $old = $a->sign_token;
        $this->post(route('projects.authorizations.resend', [$a->project, $a]), ['approver_email' => 'gerencia@example.com'])->assertSessionHasNoErrors();
        $this->get(route('projects.authorize', $old))->assertNotFound();
        Mail::assertSent(ProjectAuthorizationMail::class, fn ($m) => $m->hasTo('gerencia@example.com'));

        $this->post(route('projects.format.update', $a->project), ['format' => $this->form(), 'approver_email' => 'a@example.com'])->assertNotFound();
        $this->post(route('projects.authorize.store', $a->fresh()->sign_token), ['decision' => 'No autorizado', 'observations' => 'Muy caro', 'signer_name' => 'Luis', 'signature' => self::PNG])->assertSessionHasNoErrors();
        $this->assertSame(Project::REJECTED, $a->project->fresh()->status);
        $this->get(route('projects.show', $a->project))->assertSee('Muy caro')->assertSee('Cargar formato corregido');

        $this->post(route('projects.format.store'), ['format' => $this->form(), 'approver_email' => 'a@example.com'])->assertSessionHasErrors('format');
        $this->post(route('projects.format.update', $a->project), ['format' => $this->form(['Concepto:' => 'Más barato']), 'approver_email' => 'a@example.com'])->assertSessionHasNoErrors();
        $this->assertSame(['Más barato', Project::PENDING], [$a->project->fresh()->name, $a->project->fresh()->status]);
        $this->assertSame([1, 2], [Project::count(), ProjectAuthorization::count()]);
    }

    public function test_justification_travels_in_the_email_and_can_be_added_when_resending(): void
    {
        $a = $this->upload();
        $this->get(route('projects.authorizations.justification', [$a->project, $a]))->assertNotFound();
        Mail::assertSent(ProjectAuthorizationMail::class, fn ($m) => count($m->attachments()) === 1);

        $resend = fn (UploadedFile $file) => $this->actingAs($this->it)->post(route('projects.authorizations.resend', [$a->project, $a]), ['approver_email' => 'direccion@example.com', 'justification' => $file]);
        $resend(UploadedFile::fake()->create('j.exe', 5))->assertSessionHasErrors('justification');
        $resend(UploadedFile::fake()->create('j.pdf', 1600))->assertSessionHasErrors('justification');
        $resend(UploadedFile::fake()->createWithContent('Mi justificación.DOCX', 'uno'))->assertSessionHasNoErrors();
        $resend(UploadedFile::fake()->createWithContent('j.pdf', 'dos'))->assertSessionHasNoErrors();
        $this->assertCount(1, Storage::disk('local')->files('projects/justifications'));
        Mail::assertSent(ProjectAuthorizationMail::class, fn ($m) => collect($m->attachments())->pluck('as')->all() === ['formato-sis-aut-0001.docx', 'justificacion-sis-aut-0001.pdf'] && str_contains($m->render(), 'justificación completa'));
        $this->assertSame('dos', $this->get(route('projects.authorizations.justification', [$a->project, $a]))->assertOk()->streamedContent());

        $a->refresh();
        $this->get(route('projects.authorize', $a->sign_token))->assertSee('justificacion-sis-aut-0001.pdf');
        $this->post(route('projects.authorize.store', $a->sign_token), ['decision' => 'Autorizado', 'signer_name' => 'Luis', 'signature' => self::PNG])->assertSessionHasNoErrors();
        $this->get(route('projects.authorizations.document', [$a->project, $a]))->assertSee('justificacion-sis-aut-0001.pdf');

        // Ya firmada, no se cambia lo que se autorizó ni queda el archivo suelto.
        $resend(UploadedFile::fake()->createWithContent('j.pdf', 'tres'));
        $this->assertSame($a->justification_path, $a->fresh()->justification_path);
        $this->assertCount(1, Storage::disk('local')->files('projects/justifications'));

        $this->post(route('projects.format.store'), ['format' => $this->form(['Concepto:' => 'Otro']), 'justification' => UploadedFile::fake()->create('j.docx', 5), 'approver_email' => 'a@example.com'])->assertSessionHasNoErrors();
        $this->assertNotNull(ProjectAuthorization::latest('id')->first()->justification_path);
    }

    public function test_bad_files_and_people_without_permission_create_nothing(): void
    {
        $viewer = User::create(['name' => 'V', 'username' => 'v1', 'password' => 'secret', 'role' => 'user', 'department' => 'compras', 'active' => true, 'module_actions' => ['proyectos' => ['ver']]]);
        $this->actingAs($viewer)->post(route('projects.format.store'), ['format' => $this->form(), 'approver_email' => 'a@example.com'])->assertForbidden();

        $this->actingAs($this->it);
        foreach ([$this->form(['Concepto:' => ' ']), UploadedFile::fake()->createWithContent('x.docx', 'no es word'), UploadedFile::fake()->create('x.pdf', 5)] as $file) {
            $this->post(route('projects.format.store'), ['format' => $file, 'approver_email' => 'a@example.com'])->assertSessionHasErrors('format');
        }
        $this->post(route('projects.format.store'), ['format' => $this->form(), 'approver_email' => 'no-es-correo'])->assertSessionHasErrors('approver_email');
        $this->assertSame(0, Project::count());
        Mail::assertNothingSent();
    }

    public function test_a_mail_failure_keeps_the_project_and_says_so(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('sin correo'));
        $a = $this->upload();
        $this->assertNull($a->sent_at);
        $this->get(route('projects.show', $a->project))->assertSee('no se pudo enviar');
    }
}
