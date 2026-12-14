<?php

namespace Tests\Feature;

use App\Models\SafetyFinding;
use App\Models\SafetyIncident;
use App\Models\SafetyInspection;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SafetyFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, string $department, array $actions = []): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => $department, 'active' => true, 'module_actions' => $actions ? ['seguridad' => $actions] : null]);
    }

    public function test_inspection_findings_open_close_and_edit(): void
    {
        $safety = $this->user('seguridad1', 'seguridad industrial', ['ver', 'recorridos']);
        $viewer = $this->user('consulta', 'gerencia');
        $this->actingAs($this->user('compras1', 'compras'))->get(route('safety.inspections.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('safety.inspections.create'))->assertForbidden();

        $this->actingAs($safety)->post(route('safety.inspections.store'), ['inspected_on' => now()->toDateString(), 'responsible' => 'Eliseo', 'findings' => [
            ['area' => 'PLANTA', 'finding' => 'Extintor vencido'],
            ['area' => 'NIVEL 610', 'finding' => 'Temperatura alta', 'correction' => 'Manga de ventilación'],
            ['finding' => ''],
        ]])->assertRedirect();
        $inspection = SafetyInspection::firstOrFail();
        $this->assertSame('REC'.now()->format('my').'001', $inspection->folio);
        $this->assertSame(2, $inspection->findings()->count());
        $this->assertSame(1, $inspection->findings()->whereNull('closed_on')->count());

        $open = $inspection->findings()->whereNull('closed_on')->first();
        $this->actingAs($safety)->patch(route('safety.findings.close', $open), ['correction' => ''])->assertSessionHasErrors('correction');
        $this->actingAs($safety)->patch(route('safety.findings.close', $open), ['correction' => 'Se recargó'])->assertRedirect();
        $this->assertSame(0, SafetyFinding::whereNull('closed_on')->count());

        // Editar: conserva una, quita la otra y agrega una nueva abierta.
        $this->actingAs($safety)->put(route('safety.inspections.update', $inspection), ['inspected_on' => now()->toDateString(), 'responsible' => 'Eliseo', 'findings' => [
            ['id' => $open->id, 'area' => 'PLANTA', 'finding' => 'Extintor vencido', 'correction' => 'Se recargó'],
            ['finding' => 'Falta señalización'],
        ]])->assertRedirect();
        $this->assertSame(['Extintor vencido', 'Falta señalización'], $inspection->findings()->orderBy('id')->pluck('finding')->all());
        $this->assertEquals($open->fresh()->closed_on, now()->startOfDay());
        $this->actingAs($viewer)->get(route('safety.inspections.index', ['abiertas' => 1]))->assertOk()->assertSee($inspection->folio)->assertSee('1 abiertas');
    }

    public function test_incident_with_actions(): void
    {
        $safety = $this->user('seguridad1', 'seguridad industrial', ['ver', 'accidentes']);
        $vehicle = Vehicle::create(['identifier' => 'MIX003', 'active' => true]);
        $this->actingAs($safety)->post(route('safety.incidents.store'), ['type' => 'accidente', 'occurred_at' => now()->subHour()->format('Y-m-d H:i'),
            'vehicle_id' => $vehicle->id, 'description' => 'Golpe al descargar', 'injured_name' => 'Ignacio', 'actions' => [
                ['action' => 'Plática de EPP', 'responsible' => 'Jefe de seguridad', 'due_on' => now()->addWeek()->toDateString()],
            ]])->assertRedirect();
        $incident = SafetyIncident::firstOrFail();
        $this->assertSame('INF'.now()->format('my').'001', $incident->folio);

        $this->actingAs($safety)->patch(route('safety.actions.complete', $incident->actions()->first()))->assertRedirect();
        $this->assertNotNull($incident->actions()->first()->done_on);
        $this->actingAs($safety)->get(route('safety.incidents.show', $incident))->assertOk()->assertSee('MIX003')->assertSee('Cumplida');
    }

    public function test_pending_page_lists_open_items_and_overdue(): void
    {
        $safety = $this->user('seguridad1', 'seguridad industrial', ['ver', 'recorridos']);
        $this->actingAs($safety)->post(route('safety.inspections.store'), ['inspected_on' => now()->toDateString(), 'responsible' => 'Eliseo', 'findings' => [
            ['finding' => 'Sin fecha'],
            ['finding' => 'Vence hoy', 'responsible' => 'Taller', 'due_on' => today()->toDateString()],
            ['finding' => 'Ya venció', 'responsible' => 'Planta', 'due_on' => today()->subDay()->toDateString()],
            ['finding' => 'Corregida', 'due_on' => today()->subDay()->toDateString(), 'correction' => 'Listo'],
        ]])->assertSessionHasNoErrors();
        $incident = SafetyIncident::create(['folio' => 'INF1', 'type' => 'incidente', 'occurred_at' => now(), 'description' => 'x']);
        $incident->actions()->createMany([['action' => 'Acción vencida', 'due_on' => today()->subWeek()], ['action' => 'Acción cumplida', 'due_on' => today()->subWeek(), 'done_on' => today()]]);

        $page = $this->actingAs($safety)->get(route('safety.pending'))->assertOk()->assertDontSee('Acción cumplida');
        $this->assertSame(['Ya venció', 'Vence hoy', 'Sin fecha'], $page->viewData('findings')->pluck('finding')->all());
        // Solo tiene permiso de recorridos: cierra anomalías, no acciones.
        $page->assertSee('Cerrar anomalía')->assertDontSee(route('safety.actions.complete', $incident->actions()->first()));

        $overdue = $this->actingAs($safety)->get(route('safety.pending', ['vencidos' => 1]))->assertOk();
        $this->assertSame(['Ya venció'], $overdue->viewData('findings')->pluck('finding')->all()); // lo de hoy aún no vence
        $this->assertSame(['Acción vencida'], $overdue->viewData('actions')->pluck('action')->all());
        $this->assertSame(['Vence hoy'], $this->actingAs($safety)->get(route('safety.pending', ['q' => 'taller']))->viewData('findings')->pluck('finding')->all());

        // Editar el recorrido conserva responsable y fecha.
        $this->actingAs($safety)->get(route('safety.inspections.edit', SafetyInspection::first()))->assertOk()->assertSee('value="Taller"', false)->assertSee('value="'.today()->subDay()->toDateString().'"', false);
        $this->actingAs($safety)->get(route('safety.inspections.show', SafetyInspection::first()))->assertOk()->assertSee('Venció');
        $this->actingAs($this->user('compras1', 'compras'))->get(route('safety.pending'))->assertForbidden();
    }

    public function test_finding_and_correction_photos(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::fake('local');
        $image = fn () => \Illuminate\Http\UploadedFile::fake()->image('foto.jpg');
        $safety = $this->user('seguridad1', 'seguridad industrial', ['ver', 'recorridos']);
        $base = ['inspected_on' => now()->toDateString(), 'responsible' => 'Eliseo'];

        $this->actingAs($safety)->post(route('safety.inspections.store'), $base + ['findings' => [['finding' => 'x', 'photo' => \Illuminate\Http\UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]]])
            ->assertSessionHasErrors('findings.0.photo');
        $this->actingAs($safety)->get(route('safety.inspections.create'))->assertOk()->assertSee('El archivo debe ser una foto');

        $this->actingAs($safety)->post(route('safety.inspections.store'), $base + ['findings' => [['finding' => 'Con foto', 'photo' => $image()], ['finding' => 'Sin foto']]])->assertSessionHasNoErrors();
        $inspection = SafetyInspection::firstOrFail();
        [$with, $without] = $inspection->findings()->orderBy('id')->get()->all();
        $this->assertNull($without->photo_path);
        $url = route('safety.findings.photo', [$with, 'anomalia']);
        $this->actingAs($safety)->get($url)->assertOk()->assertHeader('content-type', 'image/jpeg');
        $this->actingAs($safety)->get(route('safety.findings.photo', [$with, 'correccion']))->assertNotFound();
        $this->actingAs($safety)->get(route('safety.pending'))->assertOk()->assertSee($url);

        // Cerrar con foto de la corrección.
        $this->actingAs($safety)->patch(route('safety.findings.close', $with), ['correction' => 'Listo', 'correction_photo' => $image()->size(9000)])
            ->assertSessionHasErrors(['correction_photo' => 'La foto pesa más de 8 MB.']);
        $this->actingAs($safety)->patch(route('safety.findings.close', $with), ['correction' => 'Listo', 'correction_photo' => $image()])->assertSessionHasNoErrors();
        $this->actingAs($safety)->get(route('safety.inspections.show', $inspection))->assertOk()->assertSee($url)->assertSee(route('safety.findings.photo', [$with, 'correccion']));
        $old = $with->fresh();

        // Editar: sin foto nueva la conserva, con foto nueva la reemplaza y borra el archivo anterior.
        $row = ['id' => $with->id, 'finding' => 'Con foto', 'correction' => 'Listo'];
        $this->actingAs($safety)->put(route('safety.inspections.update', $inspection), $base + ['findings' => [$row, ['id' => $without->id, 'finding' => 'Sin foto']]]);
        $this->assertSame($old->photo_path, $with->fresh()->photo_path);
        $this->actingAs($safety)->put(route('safety.inspections.update', $inspection), $base + ['findings' => [$row + ['photo' => $image()], ['id' => $without->id, 'finding' => 'Sin foto']]]);
        $disk->assertMissing($old->photo_path);
        $disk->assertExists([$with->fresh()->photo_path, $old->correction_photo_path]);

        $this->actingAs($this->user('compras1', 'compras'))->get($url)->assertForbidden();

        // Quitar la anomalía borra sus fotos.
        $this->actingAs($safety)->put(route('safety.inspections.update', $inspection), $base + ['findings' => [['id' => $without->id, 'finding' => 'Sin foto']]]);
        $this->assertSame([], $disk->allFiles('safety/photos'));
    }

    public function test_overdue_notice_is_emailed_only_when_needed(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $inspection = SafetyInspection::create(['folio' => 'REC1', 'inspected_on' => today(), 'responsible' => 'Eliseo']);
        $inspection->findings()->create(['finding' => 'Vence hoy', 'due_on' => today()]);
        $inspection->findings()->create(['finding' => 'Ya corregida', 'due_on' => today()->subWeek(), 'closed_on' => today()]);

        // Sin vencidos, o sin destinatarios, no se envía.
        config(['services.safety.notice_to' => 'ana@example.com, luis@example.com']);
        $this->artisan('seguridad:avisar-vencidos')->expectsOutputToContain('Sin pendientes vencidos')->assertSuccessful();
        $inspection->findings()->create(['finding' => 'Extintor vencido', 'responsible' => 'Taller', 'due_on' => today()->subDays(2)]);
        $incident = SafetyIncident::create(['folio' => 'INF1', 'type' => 'incidente', 'occurred_at' => now(), 'description' => 'x']);
        $incident->actions()->create(['action' => 'Plática de EPP', 'due_on' => today()->subWeek()]);
        config(['services.safety.notice_to' => null]);
        $this->artisan('seguridad:avisar-vencidos')->expectsOutputToContain('SAFETY_NOTICE_TO')->assertSuccessful();
        \Illuminate\Support\Facades\Mail::assertNothingSent();

        config(['services.safety.notice_to' => 'ana@example.com, luis@example.com']);
        $this->artisan('seguridad:avisar-vencidos')->assertSuccessful();
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\SafetyOverdueMail::class, function ($mail) {
            $mail->assertHasSubject('Seguridad: 2 pendientes vencidos');
            $mail->assertSeeInOrderInHtml(['Plática de EPP', 'Extintor vencido', 'Taller']); // primero lo más atrasado
            $mail->assertDontSeeInHtml('Vence hoy')->assertDontSeeInHtml('Ya corregida');

            return $mail->hasTo('ana@example.com') && $mail->hasTo('luis@example.com');
        });
    }

    public function test_sisad_import_is_repeatable(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sg');
        file_put_contents($path, json_encode(['type' => 'seguridad',
            'inspections' => [['id' => 'REC1014002', 'fecha' => '2014-10-30', 'responsable' => 'ELISEO ROSALES ', 'observaciones' => 'REPORTE']],
            'findings' => [['id' => 1005, 'recorrido' => 'REC1014002', 'area' => 'NIVEL 610', 'lugar' => '610', 'anomalia' => 'TEMPERATURAS ALTAS', 'correccion' => 'MANGA', 'fecha' => '2014-10-30']],
            'incidents' => [['id' => 'INF0912001', 'tipo' => 'ACCIDENTE', 'fecha' => '2012-08-31', 'hora' => '04:10:00', 'turno' => 'TERCERA', 'area' => 'SAN ALBERTO',
                'lugar' => 'RPA 8.2', 'nivel' => '460', 'equipo' => 'MIX003', 'nombre' => 'IGNACIO', 'puesto' => 'OPERADOR', 'actividad' => 'TRANSPORTE', 'descripcion' => 'EN TRANSITO',
                'lesion' => 'EDEMA', 'porque_paso' => 'PRISA', 'actos_inseguros' => '', 'cond_inseguras' => 'N/A', 'observaciones' => '', 'informo' => 'IGNACIO ALVARADO']],
            'actions' => [['informe' => 'INF0912001', 'accion' => 'PLATICA EPP', 'fecha' => '2012-09-25', 'responsable' => 'ELISEO']],
        ]));

        $this->artisan('sisad:importar-seguridad', ['archivo' => $path])->assertSuccessful();
        $this->assertSame(0, SafetyInspection::count());
        $this->artisan('sisad:importar-seguridad', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        $this->artisan('sisad:importar-seguridad', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        unlink($path);

        $this->assertSame(1, SafetyFinding::count());
        $this->assertNotNull(SafetyFinding::first()->closed_on);
        $incident = SafetyIncident::with('actions')->firstOrFail();
        $this->assertSame(1, $incident->actions->count());
        $this->assertSame('TURNO DE TERCERA', $incident->shift);
        $this->assertSame('RPA 8.2 NIVEL 460', $incident->place);
        $this->assertSame('Por qué pasó: PRISA', $incident->causes);
        $this->assertSame('2012-08-31 04:10', $incident->occurred_at->format('Y-m-d H:i'));
    }
}
