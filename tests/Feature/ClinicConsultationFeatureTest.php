<?php

namespace Tests\Feature;

use App\Models\MedicalConsultation;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClinicConsultationFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, string $department = 'clinica', string $role = 'admin', array $actions = []): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => $role, 'department' => $department, 'active' => true, 'module_actions' => $actions]);
    }

    private function payload(array $extra = []): array
    {
        return $extra + ['consulted_at' => now()->subMinute()->toDateTimeString(), 'kind' => 'general', 'full_name' => 'Persona Prueba', 'company' => 'X', 'disposition' => 'labora', 'attended_by' => 'Médico',
            'data' => ['allergies' => 'Penicilina', 'reason' => 'Dolor secreto', 'diagnosis' => 'Cefalea']];
    }

    public function test_consultation_is_encrypted_and_takes_the_batch_that_expires_first(): void
    {
        $doctor = $this->user('medico');
        $this->actingAs($doctor)->post(route('clinic.medicines.store'), ['name' => 'Paracetamol 500 mg', 'kind' => 'medicamento', 'unit' => 'tabletas', 'min_stock' => 5])->assertSessionHasNoErrors();
        $medicine = Medicine::sole();
        $entry = route('clinic.medicines.entry', $medicine);
        $this->actingAs($doctor)->post($entry, ['quantity' => 5])->assertSessionHasErrors('expires_on');
        $this->actingAs($doctor)->post($entry, ['quantity' => 10, 'lot' => 'TARDE', 'expires_on' => now()->addYear()->toDateString()])->assertSessionHasNoErrors();
        $this->actingAs($doctor)->post($entry, ['quantity' => 4, 'lot' => 'PRONTO', 'expires_on' => now()->addDays(20)->toDateString()])->assertSessionHasNoErrors();
        $medicine->batches()->create(['lot' => 'CADUCADO', 'expires_on' => now()->subDay()->toDateString(), 'quantity' => 50]);

        $this->actingAs($doctor)->get(route('clinic.consultations.create'))->assertOk()->assertSee('Paracetamol 500 mg (14 tabletas)');
        // No alcanza (lo caducado no cuenta): no se guarda nada.
        $this->actingAs($doctor)->post(route('clinic.consultations.store'), $this->payload(['medicines' => [['id' => $medicine->id, 'quantity' => 15]]]))->assertSessionHasErrors('medicines');
        $this->assertSame([0, 14], [MedicalConsultation::count(), (int) Medicine::withStock()->sole()->stock]);

        $this->actingAs($doctor)->post(route('clinic.consultations.store'), $this->payload(['medicines' => [['id' => $medicine->id, 'quantity' => 4], ['id' => $medicine->id, 'quantity' => 5], ['id' => '', 'quantity' => 1]]]))->assertSessionHasNoErrors();
        $consultation = MedicalConsultation::sole();
        $this->assertSame(['TARDE' => 5, 'PRONTO' => 0, 'CADUCADO' => 50], MedicineBatch::pluck('quantity', 'lot')->all());
        $this->assertStringNotContainsString('secreto', DB::table('medical_consultations')->value('data'));
        $this->actingAs($doctor)->get(route('clinic.consultations.show', $consultation))->assertOk()->assertSee('Dolor secreto')->assertSee('lote PRONTO');
        $this->assertSame([$medicine->id], Medicine::low()->pluck('id')->all());
        foreach (['clinic.medicines.index', 'clinic.consultations.index', 'panels.clinica'] as $route) {
            $this->actingAs($doctor)->get(route($route))->assertOk();
        }
        $this->actingAs($doctor)->get(route('clinic.medicines.index', ['ver' => 'caducado']))->assertSee('50 caducados');

        // Seguimiento: misma persona y alergias; aparece la consulta anterior.
        $this->actingAs($doctor)->get(route('clinic.consultations.create', ['anterior' => $consultation->id]))->assertSee('Persona Prueba')->assertSee('Penicilina')->assertDontSee('Dolor secreto');
        $this->actingAs($doctor)->put(route('clinic.consultations.update', $consultation), $this->payload(['kind' => 'accidente']))->assertSessionHasNoErrors();
        $this->assertSame('accidente', $consultation->fresh()->kind);

        // Baja de lo caducado con motivo.
        $expired = MedicineBatch::firstWhere('lot', 'CADUCADO');
        $this->actingAs($doctor)->patch(route('clinic.medicines.adjust', $expired), ['counted' => 0])->assertSessionHasErrors('note');
        $this->actingAs($doctor)->patch(route('clinic.medicines.adjust', $expired), ['counted' => 0, 'note' => 'Caducado'])->assertSessionHasNoErrors();
        $this->assertSame([-50, 'ajuste'], [$medicine->movements()->first()->quantity, $medicine->movements()->first()->type]);
        $this->actingAs($doctor)->get(route('clinic.medicines.show', $medicine))->assertOk()->assertSee($consultation->folio);
    }

    public function test_clinic_data_stays_confidential(): void
    {
        foreach (['sistemas', 'gerencia', 'recursos humanos'] as $i => $department) {
            $user = $this->user('ajeno'.$i, $department);
            $this->actingAs($user)->get(route('clinic.consultations.index'))->assertForbidden();
            $this->actingAs($user)->get(route('clinic.medicines.index'))->assertForbidden();
        }
        $paramedic = $this->user('paramedico', 'clinica', 'user', ['clinica' => ['ver', 'capturar']]);
        $this->actingAs($paramedic)->get(route('clinic.consultations.create'))->assertOk();
        $this->actingAs($paramedic)->post(route('clinic.medicines.store'), ['name' => 'X', 'kind' => 'curacion', 'unit' => 'pza', 'min_stock' => 0])->assertForbidden();
    }
}
