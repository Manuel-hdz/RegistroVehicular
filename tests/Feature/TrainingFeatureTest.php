<?php

namespace Tests\Feature;

use App\Models\Personnel;
use App\Models\Training;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainingFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, array $actions): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => 'recursos humanos', 'active' => true, 'module_actions' => ['rrhh' => $actions]]);
    }

    public function test_training_attendees_dc3_and_appointment_letter(): void
    {
        config(['compras.company.name' => 'EMPRESA DE PRUEBA SA DE CV', 'compras.company.rfc' => 'EPR010101AB1']);
        $viewer = $this->user('consulta', ['ver']);
        $hr = $this->user('rh', ['ver', 'personal']);
        $juan = Personnel::create(['employee_number' => '10', 'first_name' => 'Juan', 'last_name' => 'Perez', 'middle_name' => 'Ruiz',
            'curp' => 'PEJU800101HZSRRN09', 'position' => 'OPERADOR', 'department' => 'CHARCAS', 'active' => true]);
        $ana = Personnel::create(['employee_number' => '11', 'first_name' => 'Ana', 'last_name' => 'Gomez', 'active' => true]);

        $payload = ['name' => 'Trabajos en altura', 'standard' => 'NOM-009-STPS-2011', 'hours' => 8, 'modality' => 1, 'objective' => 4,
            'thematic_area' => 6000, 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-02', 'instructor_type' => 'externo',
            'instructor' => 'Capacitadora Norte', 'instructor_registry' => 'CANO-123456'];
        $this->actingAs($viewer)->post(route('trainings.store'), $payload)->assertForbidden();
        $this->actingAs($hr)->post(route('trainings.store'), array_merge($payload, ['ends_on' => '2026-11-30']))->assertSessionHasErrors('ends_on');
        $this->actingAs($hr)->post(route('trainings.store'), $payload)->assertRedirect();
        $training = Training::firstOrFail();

        $this->actingAs($hr)->post(route('trainings.attendees.store', $training), ['personnel_ids' => [$juan->id, $ana->id]])->assertRedirect();
        $this->actingAs($hr)->post(route('trainings.attendees.store', $training), ['personnel_ids' => [$juan->id]])->assertRedirect();
        $this->assertSame(2, $training->personnel()->count());
        $this->actingAs($hr)->delete(route('trainings.attendees.destroy', [$training, $ana]))->assertRedirect();
        $this->assertSame([$juan->id], $training->personnel()->pluck('personnels.id')->all());

        $this->actingAs($viewer)->get(route('trainings.index', ['anio' => 2026]))->assertOk()->assertSee('Trabajos en altura')->assertDontSee('Nueva capacitación');
        $this->actingAs($viewer)->get(route('trainings.show', $training))->assertOk()->assertSee('Juan')->assertSee('6000 · Seguridad');
        $this->actingAs($viewer)->get(route('trainings.dc3', [$training, 'personnel_id' => $juan->id]))->assertOk()
            ->assertSee('Perez Ruiz Juan')->assertSee('<span>0</span>', false)->assertSee('EMPRESA DE PRUEBA SA DE CV')->assertSee('CANO-123456')->assertSee('Trabajos en altura');
        $this->actingAs($viewer)->get(route('trainings.dc3', [$training, 'personnel_id' => $ana->id]))->assertNotFound();

        $this->actingAs($viewer)->post(route('personnel.appointments.store', $juan), ['appointed_on' => '2026-12-05', 'position' => 'SUPERVISOR'])->assertForbidden();
        $this->actingAs($hr)->post(route('personnel.appointments.store', $juan), ['appointed_on' => '2026-12-05', 'area' => 'CHARCAS', 'position' => 'SUPERVISOR', 'objective' => 'Coordinar la cuadrilla'])->assertRedirect();
        $appointment = $juan->appointments()->firstOrFail();
        $this->actingAs($viewer)->get(route('personnel.appointments.letter', [$juan, $appointment]))->assertOk()
            ->assertSee('5 de diciembre de 2026')->assertSee('SUPERVISOR')->assertSee('Coordinar la cuadrilla');
        $this->actingAs($viewer)->get(route('personnel.appointments.letter', [$ana, $appointment]))->assertNotFound();
        $this->actingAs($viewer)->get(route('personnel.index', ['personnel_id' => $juan->id]))->assertOk()
            ->assertSee('Trabajos en altura')->assertSee('Nombramientos')->assertDontSee('Nuevo nombramiento');

        $this->actingAs($hr)->delete(route('trainings.destroy', $training))->assertRedirect(route('trainings.index'));
        $this->assertSame(0, $juan->trainings()->count());
    }
}
