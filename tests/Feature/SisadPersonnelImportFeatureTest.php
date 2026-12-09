<?php

namespace Tests\Feature;

use App\Models\Personnel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SisadPersonnelImportFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function employee(array $overrides = []): array
    {
        return array_merge([
            'rfc' => 'PEJU800101AB1', 'numero' => '1500', 'curp' => 'PEJU800101HZSRRN09', 'nombre' => 'JUAN', 'paterno' => 'PEREZ', 'materno' => 'RUIZ',
            'activo' => true, 'sueldo_diario' => 450.5, 'tipo_sangre' => 'O +', 'nss' => '12345678901', 'fecha_ingreso' => '2024-03-01',
            'puesto' => 'OPERADOR', 'area' => 'CHARCAS', 'cuenta_bancaria' => '998877', 'jornada' => 12, 'domicilio' => 'Calle 1, Col. Centro',
            'nacionalidad' => 'MEXICANA', 'telefono' => '4931234567', 'estado_civil' => 'CASADO', 'observaciones' => null,
            'contacto_emergencia' => 'MARIA LOPEZ', 'telefono_emergencia' => '4937654321', 'discapacidad' => 'NO', 'dependientes' => 2,
            'escolaridad' => 'Secundaria', 'documento_estudios' => 'Certificado', 'tipo_escuela' => 'Pública', 'carrera' => null,
            'lugar_nacimiento' => 'FRESNILLO', 'centro_costos' => 'CONT025', 'centro_costos_nombre' => 'CHARCAS', 'derecho_alimentos' => true,
            'foto' => null,
        ], $overrides);
    }

    private function file(array $employees, array $beneficiaries = [], array $movements = [], array $extra = []): string
    {
        $path = tempnam(sys_get_temp_dir(), 'personal').'.json';
        file_put_contents($path, json_encode(['type' => 'personal', 'employees' => $employees, 'beneficiaries' => $beneficiaries, 'movements' => $movements] + $extra));

        return $path;
    }

    private function user(string $username, array $actions): User
    {
        return User::create([
            'name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => 'recursos humanos', 'active' => true, 'module_actions' => ['rrhh' => $actions],
        ]);
    }

    public function test_import_updates_existing_creates_new_and_is_idempotent(): void
    {
        Storage::fake('local');
        $existing = Personnel::create(['employee_number' => '1500', 'first_name' => 'Juan', 'last_name' => 'Perez', 'email' => 'juan@example.com', 'active' => true]);
        $image = imagecreatetruecolor(20, 20);
        ob_start();
        imagejpeg($image);
        $photo = base64_encode((string) ob_get_clean());
        $file = $this->file(
            [
                $this->employee(),
                $this->employee(['rfc' => 'GOAN700101XX1', 'numero' => '900', 'curp' => 'GOAN700101MZSMRN01', 'nombre' => 'ANA', 'paterno' => 'GOMEZ', 'activo' => false, 'foto' => $photo]),
                $this->employee(['rfc' => 'SINNUM', 'numero' => null]),
            ],
            [['rfc' => 'PEJU800101AB1', 'nombre' => 'MARIA LOPEZ', 'parentesco' => 'ESPOSA', 'edad' => 40, 'porcentaje' => 100.0]],
            [
                ['rfc' => 'GOAN700101XX1', 'tipo' => 'baja', 'fecha' => '2025-06-30', 'fecha_ingreso' => '2020-01-15', 'area' => 'OPERACION', 'puesto' => 'AYUDANTE', 'observaciones' => 'RENUNCIA'],
                ['rfc' => 'PEJU800101AB1', 'tipo' => 'cambio_puesto', 'fecha' => '2025-01-10', 'fecha_ingreso' => null, 'area' => 'CHARCAS', 'puesto' => 'OPERADOR', 'observaciones' => null],
            ],
        );

        // La simulación no guarda nada.
        $this->artisan('sisad:importar-personal', ['archivo' => $file])->assertSuccessful();
        $this->assertSame(1, Personnel::count());
        $this->assertNull($existing->refresh()->daily_salary);

        $this->artisan('sisad:importar-personal', ['archivo' => $file, '--aplicar' => true])->assertSuccessful();
        $existing->refresh();
        $this->assertSame('450.50', $existing->daily_salary);
        $this->assertSame('O+', $existing->blood_type);
        $this->assertSame('CHARCAS', $existing->cost_control_name);
        $this->assertSame('juan@example.com', $existing->email); // lo que SISAD no trae se conserva
        $this->assertSame('Masculino', $existing->sex);
        $this->assertSame('1980-01-01', $existing->birth_date->format('Y-m-d'));
        $this->assertTrue($existing->food_allowance);
        $this->assertNull($existing->disability);
        $this->assertSame(1, $existing->beneficiaries()->count());
        $this->assertEqualsCanonicalizing(['alta', 'cambio_puesto'], $existing->movements()->pluck('type')->all());

        $ana = Personnel::where('employee_number', '900')->firstOrFail();
        $this->assertFalse($ana->active);
        $this->assertSame('2025-06-30', $ana->terminated_at->format('Y-m-d'));
        $this->assertNotNull($ana->photo_path);
        Storage::disk('local')->assertExists($ana->photo_path);
        $this->assertSame(3, $ana->movements()->count()); // alta 2020, baja 2025 y alta de su fecha de ingreso
        $this->assertSame(2, Personnel::count());

        // Repetir no duplica nada.
        $this->artisan('sisad:importar-personal', ['archivo' => $file, '--aplicar' => true])->assertSuccessful();
        $this->assertSame(2, Personnel::count());
        $this->assertSame(1, $existing->beneficiaries()->count());
        $this->assertSame(5, \App\Models\PersonnelMovement::count());
    }

    public function test_import_brings_trainings_and_appointments(): void
    {
        $course = ['clave' => 'CAP1212038', 'nombre' => 'LA ELECTRICIDAD ES PARA LOS ESPECIALISTAS', 'norma' => 'NOM-029-STPS-2011', 'tema' => null,
            'descripcion' => null, 'horas' => 1.0, 'modalidad' => 1, 'objetivo' => 4, 'inicio' => '2012-11-15', 'fin' => '2012-11-15',
            'tipo_instructor' => 'INTERNO', 'instructor' => 'ALEJANDRO PACHECO', 'registro_stps' => null];
        $file = $this->file([$this->employee()], [], [], [
            'trainings' => [$course, array_merge($course, ['clave' => 'CAP0', 'nombre' => 'SIN ASISTENTES', 'modalidad' => 0, 'objetivo' => 0])],
            'training_attendees' => [['rfc' => 'PEJU800101AB1', 'clave' => 'CAP1212038'], ['rfc' => 'OTRO000000XX0', 'clave' => 'CAP1212038'], ['rfc' => 'PEJU800101AB1', 'clave' => 'NOEXISTE']],
            'appointments' => [['id' => 60, 'rfc' => 'PEJU800101AB1', 'fecha' => '2015-09-21', 'area' => 'SAN ALBERTO', 'puesto' => 'SUPERVISOR', 'objetivo' => 'REVISAR OBRA']],
        ]);

        $this->artisan('sisad:importar-personal', ['archivo' => $file, '--aplicar' => true])->assertSuccessful();
        $this->artisan('sisad:importar-personal', ['archivo' => $file, '--aplicar' => true])->assertSuccessful();

        $person = Personnel::where('employee_number', '1500')->firstOrFail();
        $this->assertSame(2, \App\Models\Training::count());
        $this->assertSame(['CAP1212038'], $person->trainings()->pluck('legacy_code')->all());
        $this->assertSame('interno', $person->trainings()->first()->instructor_type);
        $this->assertNull(\App\Models\Training::where('legacy_code', 'CAP0')->value('modality'));
        $this->assertSame(1, $person->appointments()->count());
        $this->assertSame('SUPERVISOR', $person->appointments()->first()->position);
    }

    public function test_salary_permission_beneficiaries_and_history(): void
    {
        $person = Personnel::create(['employee_number' => '77', 'first_name' => 'Luis', 'last_name' => 'Soto', 'daily_salary' => 500, 'position' => 'Operador', 'active' => true]);
        $hr = $this->user('rrhh', ['ver', 'personal']);
        $payroll = $this->user('nominas', ['ver', 'personal', 'sueldos']);

        $this->actingAs($hr)->get(route('personnel.index', ['personnel_id' => $person->id]))->assertOk()->assertDontSee('Sueldo diario')->assertDontSee('$500.00');
        $this->actingAs($payroll)->get(route('personnel.index', ['personnel_id' => $person->id]))->assertOk()->assertSee('Sueldo diario')->assertSee('$500.00');

        // Sin permiso de sueldos no se puede cambiar el sueldo aunque se envíe.
        $payload = ['employee_number' => '77', 'first_name' => 'Luis', 'last_name' => 'Soto', 'position' => 'Supervisor', 'daily_salary' => 999, 'active' => 1];
        $this->actingAs($hr)->put(route('personnel.update', $person), $payload)->assertRedirect();
        $this->assertSame('500.00', $person->refresh()->daily_salary);
        $this->assertSame('cambio_puesto', $person->movements()->first()->type);
        $this->actingAs($payroll)->put(route('personnel.update', $person), $payload)->assertRedirect();
        $this->assertSame('999.00', $person->refresh()->daily_salary);

        $this->actingAs($hr)->post(route('personnel.beneficiaries.store', $person), ['name' => 'Ana Soto', 'relationship' => 'Hija', 'percentage' => 60])->assertRedirect();
        $this->actingAs($hr)->post(route('personnel.beneficiaries.store', $person), ['name' => 'Otro', 'percentage' => 50])->assertSessionHasErrors('percentage');
        $this->assertSame(1, $person->beneficiaries()->count());

        $this->actingAs($hr)->patch(route('personnel.deactivate', $person), ['terminated_at' => '2026-12-01', 'reason' => 'Renuncia voluntaria'])->assertRedirect();
        $leave = $person->movements()->where('type', 'baja')->firstOrFail();
        $this->assertSame('Renuncia voluntaria', $leave->notes);
        $this->assertSame($hr->id, $leave->user_id);

        // Las bajas no aparecen en la lista por omisión.
        $this->actingAs($hr)->get(route('personnel.index'))->assertOk()->assertDontSee('77 - ');
        $this->actingAs($hr)->get(route('personnel.index', ['estado' => 'bajas']))->assertOk()->assertSee('Renuncia voluntaria');
    }
}
