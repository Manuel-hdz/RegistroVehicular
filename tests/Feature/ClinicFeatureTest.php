<?php

namespace Tests\Feature;

use App\Models\MedicalExam;
use App\Models\Personnel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClinicFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, string $role, string $department, array $actions = [], array $permissions = []): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => $role, 'department' => $department,
            'active' => true, 'module_actions' => $actions, 'module_permissions' => $permissions]);
    }

    public function test_only_clinic_superadmin_or_granted_users_see_medical_files(): void
    {
        $exam = MedicalExam::create(['folio' => 'HIS1226001', 'exam_type' => 'ingreso', 'full_name' => 'Juan Perez', 'examined_on' => '2026-12-01',
            'data' => ['laboratorio' => ['glicemia' => '95']]]);

        $allowed = [
            $this->user('root', 'superadmin', 'sistemas'),
            $this->user('medico', 'admin', 'clinica'),
            $this->user('enfermera', 'user', 'clinica'),
            $this->user('rhjefe', 'admin', 'recursos humanos', [], ['clinica']),
        ];
        $denied = [
            $this->user('sistemas', 'admin', 'sistemas'),
            $this->user('gerente', 'admin', 'gerencia'),
            $this->user('rh', 'user', 'recursos humanos', ['rrhh' => ['ver', 'personal']]),
        ];
        foreach ($allowed as $user) {
            $this->actingAs($user)->get(route('clinic.show', $exam))->assertOk()->assertSee('95');
        }
        foreach ($denied as $user) {
            $this->actingAs($user)->get(route('clinic.show', $exam))->assertForbidden();
            $this->actingAs($user)->get(route('clinic.index'))->assertForbidden();
            $this->assertFalse($user->canAccessSection('clinica'));
        }
        // La enfermera solo consulta; el médico (administrador de su módulo) captura.
        $this->actingAs($allowed[2])->get(route('clinic.create'))->assertForbidden();
        $this->actingAs($allowed[1])->get(route('clinic.create'))->assertOk();
        $this->actingAs($allowed[1])->delete(route('clinic.destroy', $exam))->assertForbidden(); // borrar: solo SuperAdmin
        $this->actingAs($allowed[0])->delete(route('clinic.destroy', $exam))->assertRedirect();
        $this->assertSame(0, MedicalExam::count());
    }

    public function test_capture_encrypts_data_and_replaces_the_pending_periodic(): void
    {
        $doctor = $this->user('medico', 'user', 'clinica', ['clinica' => ['capturar']]);
        $person = Personnel::create(['employee_number' => '120', 'first_name' => 'Ana', 'last_name' => 'Lopez', 'position' => 'Operador', 'active' => true]);
        $old = MedicalExam::create(['folio' => 'HIS1225001', 'exam_type' => 'ingreso', 'personnel_id' => $person->id, 'full_name' => 'Ana Lopez',
            'examined_on' => '2025-12-01', 'next_exam_on' => '2026-12-01', 'legacy_source' => 'sisad']);

        $gone = Personnel::create(['employee_number' => '121', 'first_name' => 'Baja', 'last_name' => 'Dada', 'active' => false]);
        MedicalExam::create(['folio' => 'HIS1225002', 'exam_type' => 'ingreso', 'personnel_id' => $gone->id, 'full_name' => 'Baja Dada',
            'examined_on' => '2025-12-01', 'next_exam_on' => '2026-12-01']);
        $person->update(['department' => 'CHARCAS']);
        $this->actingAs($doctor)->get(route('clinic.index'))->assertOk()->assertSee('<strong>1</strong> pendiente', false)->assertSee('HIS1225001')->assertDontSee('HIS1225002');
        $this->actingAs($doctor)->get(route('clinic.index', ['estado' => 'inactivos']))->assertOk()->assertSee('HIS1225002')->assertDontSee('HIS1225001');
        $this->actingAs($doctor)->get(route('clinic.periodic'))->assertOk()->assertSee('CHARCAS')->assertSee('Registrar periódico')->assertSee('Pendiente')
            ->assertDontSee(route('clinic.create', ['personnel_id' => $gone->id]), false);
        $this->actingAs($doctor)->get(route('clinic.create', ['personnel_id' => $person->id]))->assertOk()->assertSee('Ana Lopez');

        $payload = ['exam_type' => 'periodico', 'examined_on' => '2026-12-09', 'personnel_id' => $person->id, 'employee_number' => '120',
            'full_name' => 'Ana Lopez', 'next_exam_on' => '2027-12-09',
            'data' => ['laboratorio' => ['glicemia' => 'GLUCOSA-SECRETA-118', 'hiv' => ''], 'signos' => ['peso_kg' => '70.5'], 'ignorado' => ['x' => 'y']],
            'work_history' => [['lugar' => 'Mina Norte', 'tiempo' => '2 años'], ['lugar' => '']]];
        $this->actingAs($doctor)->post(route('clinic.store'), array_merge($payload, ['data' => ['signos' => ['peso_kg' => 'abc']]]))->assertSessionHasErrors('data.signos.peso_kg');
        $this->actingAs($doctor)->post(route('clinic.store'), $payload)->assertRedirect();

        $exam = MedicalExam::where('folio', 'HIS1226001')->firstOrFail();
        $this->assertEquals(['laboratorio' => ['glicemia' => 'GLUCOSA-SECRETA-118'], 'signos' => ['peso_kg' => '70.5'],
            'trabajo' => [['lugar' => 'Mina Norte', 'tiempo' => '2 años']]], $exam->data);
        $raw = DB::table('medical_exams')->where('id', $exam->id)->value('data');
        $this->assertStringNotContainsString('GLUCOSA-SECRETA', $raw); // cifrado en la base
        $this->assertNull($old->refresh()->next_exam_on); // el nuevo examen reemplaza el periódico pendiente
        $this->assertStringNotContainsString('GLUCOSA-SECRETA', (string) DB::table('audit_logs')->get()->toJson());

        $this->actingAs($doctor)->get(route('clinic.show', $exam))->assertOk()->assertSee('GLUCOSA-SECRETA-118')->assertSee('Mina Norte')->assertSee('HIS1225001');
        $this->actingAs($doctor)->get(route('clinic.print', $exam))->assertOk()->assertSee('HISTORIAL CLÍNICO')->assertSee('GLUCOSA-SECRETA-118')->assertSee('Mina Norte');
        $this->actingAs($doctor)->get(route('clinic.index', ['buscar' => 'lopez ana']))->assertOk()->assertSee('HIS1226001');

        $this->actingAs($doctor)->put(route('clinic.update', $old), array_merge($payload, ['examined_on' => '2025-12-01', 'next_exam_on' => '']))->assertRedirect();
        $this->assertNull($old->refresh()->legacy_source); // editado aquí: la importación ya no lo pisa
    }

    public function test_import_links_people_and_keeps_local_edits(): void
    {
        $person = Personnel::create(['employee_number' => '00120', 'first_name' => 'Ana', 'last_name' => 'Lopez', 'active' => true]);
        Personnel::create(['employee_number' => '7', 'first_name' => 'Luis', 'last_name' => 'Ruiz', 'active' => true]);
        MedicalExam::create(['folio' => 'HIS0101003', 'exam_type' => 'ingreso', 'full_name' => 'Editado', 'examined_on' => '2020-01-01']);
        $row = fn (array $overrides) => array_merge(['folio' => 'HIS0101001', 'clasificacion' => 'PERIODICO', 'puesto' => 'OPERADOR', 'fecha' => '2026-01-10',
            'nombre' => 'ANA LOPEZ', 'numero' => '120', 'empresa' => 'CLF MARCA', 'medico' => 'DR X', 'proximo' => '2027-01-10',
            'data' => ['laboratorio' => ['glicemia' => '90'], 'trabajo' => [['lugar' => 'MINA']]]], $overrides);
        $path = tempnam(sys_get_temp_dir(), 'clin').'.json';
        file_put_contents($path, json_encode(['type' => 'clinica', 'companies' => [
            ['id_empresa' => 47, 'nom_empresa' => ' Construcciones  Fresnillo ', 'razon_social' => 'CF SA', 'tipo_empresa' => 'CONSTRUCCION', 'calle' => 'MERCURIO',
                'numero_ext' => '', 'numero_int' => '101', 'colonia' => 'FORTUNA', 'ciudad' => 'FRESNILLO', 'estado' => 'ZACATECAS', 'telefono' => '4931171846'],
        ], 'exams' => [
            $row([]),
            $row(['folio' => 'HIS0101002', 'clasificacion' => 'EMPRESA EXTERNA', 'nombre' => 'luis  ruiz', 'numero' => null, 'proximo' => null]),
            $row(['folio' => 'HIS0101003', 'nombre' => 'NO TOCAR']),
            $row(['folio' => 'HIS0101004', 'fecha' => null]),
        ]]));

        $this->artisan('sisad:importar-clinica', ['archivo' => $path])->assertSuccessful();
        $this->assertSame(1, MedicalExam::count());
        $this->artisan('sisad:importar-clinica', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        $this->artisan('sisad:importar-clinica', ['archivo' => $path, '--aplicar' => true])
            ->expectsTable(['Concepto', 'Cantidad'], [['Historiales nuevos', 0], ['Historiales actualizados', 0], ['Editados aquí (no se tocan)', 1],
                ['Sin fecha o sin nombre (no se importan)', 1], ['Ligados a un empleado', 2]])->assertSuccessful();
        unlink($path);

        $company = \App\Models\ClinicCompany::sole();
        $this->assertSame(['CONSTRUCCIONES FRESNILLO', 'MERCURIO 101, FORTUNA, FRESNILLO, ZACATECAS'], [$company->name, $company->address]);
        $ana = MedicalExam::where('folio', 'HIS0101001')->firstOrFail();
        $this->assertSame([$person->id, 'periodico', '2027-01-10', '90'], [$ana->personnel_id, $ana->exam_type, $ana->next_exam_on->toDateString(), $ana->value('laboratorio', 'glicemia')]);
        $luis = MedicalExam::where('folio', 'HIS0101002')->firstOrFail();
        $this->assertSame(['externo', 'Luis'], [$luis->exam_type, $luis->personnel->first_name]);
        $this->assertSame('Editado', MedicalExam::where('folio', 'HIS0101003')->value('full_name'));
        $this->assertSame(3, MedicalExam::count());
    }

    public function test_companies_and_reports(): void
    {
        $doctor = $this->user('medico', 'user', 'clinica', ['clinica' => ['ver', 'capturar']]);
        $reader = $this->user('paramedico', 'user', 'clinica', ['clinica' => ['ver']]);
        $this->actingAs($doctor)->post(route('clinic.companies.store'), ['name' => 'grupo creo', 'phone' => '449', 'active' => '1'])->assertRedirect();
        $this->actingAs($doctor)->post(route('clinic.companies.store'), ['name' => 'GRUPO CREO'])->assertSessionHasErrors('name');
        $this->actingAs($reader)->post(route('clinic.companies.store'), ['name' => 'OTRA'])->assertForbidden();
        $company = \App\Models\ClinicCompany::sole();
        $this->actingAs($doctor)->put(route('clinic.companies.update', $company), ['name' => 'Grupo Creo', 'active' => '0'])->assertRedirect();
        $this->assertFalse($company->fresh()->active);
        $this->actingAs($reader)->get(route('clinic.companies.index'))->assertOk()->assertSee('GRUPO CREO')->assertSee('Inactiva');

        MedicalExam::create(['folio' => 'HIS1226001', 'exam_type' => 'externo', 'full_name' => 'Ext Uno', 'company' => 'GRUPO CREO', 'examined_on' => '2026-12-02']);
        MedicalExam::create(['folio' => 'HIS1226002', 'exam_type' => 'periodico', 'full_name' => 'Per Uno', 'examined_on' => '2026-12-02',
            'data' => ['resultado' => ['resultado' => 'APTO-SECRETO', 'imss' => 'NO']]]);
        $range = ['desde' => '2026-12-01', 'hasta' => '2026-12-31'];
        $this->actingAs($reader)->get(route('clinic.reports', $range))->assertOk()->assertSee('GRUPO CREO')->assertSee('HIS1226002');
        $this->actingAs($reader)->get(route('clinic.reports', ['reporte' => 'semanal'] + $range))->assertOk()->assertSee('02/12/2026');
        $this->actingAs($reader)->get(route('clinic.reports', ['reporte' => 'resultados'] + $range))->assertOk()->assertSee('APTO-SECRETO')->assertDontSee('Ext Uno');
        $this->actingAs($this->user('gerente', 'admin', 'gerencia'))->get(route('clinic.reports'))->assertForbidden();
    }

    public function test_designated_doctor_signs_current_year_exams(): void
    {
        $doctor = $this->user('medico', 'user', 'clinica', ['clinica' => ['ver', 'capturar']]);
        $old = MedicalExam::create(['folio' => 'HIS0125001', 'exam_type' => 'ingreso', 'full_name' => 'Viejo', 'doctor' => 'DR ANTERIOR', 'examined_on' => now()->subYear()->toDateString()]);
        $current = MedicalExam::create(['folio' => 'HIS0126001', 'exam_type' => 'ingreso', 'full_name' => 'Nuevo', 'doctor' => 'DR ANTERIOR', 'examined_on' => now()->startOfYear()->toDateString()]);

        $this->actingAs($doctor)->post(route('clinic.doctors.store'), ['name' => 'dra. laura ruiz'])->assertRedirect();
        $this->actingAs($doctor)->post(route('clinic.doctors.store'), ['name' => 'dra. laura ruiz', 'license' => '1234567'])->assertRedirect();
        $designated = \App\Models\ClinicDoctor::sole();
        $this->actingAs($doctor)->post(route('clinic.doctors.designate', $designated))->assertRedirect();
        $this->assertSame(['DR ANTERIOR', 'DRA. LAURA RUIZ'], [$old->fresh()->doctor, $current->fresh()->doctor]);
        $this->actingAs($doctor)->get(route('clinic.create'))->assertSee('value="DRA. LAURA RUIZ"', false);

        $this->actingAs($doctor)->put(route('clinic.update', $current), ['exam_type' => 'ingreso', 'examined_on' => $current->examined_on->toDateString(),
            'full_name' => 'Nuevo', 'doctor' => 'OTRO'])->assertRedirect();
        $this->assertSame('DRA. LAURA RUIZ', $current->fresh()->doctor);
        $this->actingAs($doctor)->get(route('clinic.print', $current))->assertOk()->assertSee('Médico ocupacional designado')->assertSee('Céd. Prof. 1234567')
            ->assertSee('NOM-004-SSA3-2012')->assertDontSee('Trabajador / candidato');
    }
}
