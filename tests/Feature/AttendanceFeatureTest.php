<?php

namespace Tests\Feature;

use App\Models\AttendancePunch;
use App\Models\Personnel;
use App\Models\PersonnelCardexEntry;
use App\Models\User;
use App\Models\WorkShift;
use App\Services\AttendanceCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AttendanceFeatureTest extends TestCase
{
    use RefreshDatabase;

    private WorkShift $office;

    protected function setUp(): void
    {
        parent::setUp();
        $this->office = WorkShift::create(['name' => 'OFICINA', 'start_time' => '08:00', 'end_time' => '17:00', 'tolerance_minutes' => 10, 'rest_days' => '6,7', 'active' => true]);
    }

    private function person(string $number, ?WorkShift $shift = null, string $department = 'OPERACION'): Personnel
    {
        return Personnel::create(['employee_number' => $number, 'first_name' => 'Persona', 'last_name' => 'N'.$number, 'department' => $department,
            'active' => true, 'work_shift_id' => $shift?->id]);
    }

    private function punch(Personnel $person, string $at): void
    {
        AttendancePunch::create(['employee_number' => $person->employee_number, 'personnel_id' => $person->id, 'punched_at' => $at]);
    }

    private function user(array $actions): User
    {
        return User::create(['name' => 'Rh', 'username' => 'rh'.count($actions), 'password' => 'secret', 'role' => 'user',
            'department' => 'recursos humanos', 'active' => true, 'module_actions' => ['rrhh' => $actions]]);
    }

    public function test_sync_endpoint_requires_token_and_ignores_duplicates(): void
    {
        $person = $this->person('57');
        $payload = ['checadas' => [
            ['empleado' => '57', 'fecha' => '2026-12-07', 'hora' => '07:58:10'],
            ['empleado' => '57', 'fecha' => '2026-12-07', 'hora' => '17:03:00'],
            ['empleado' => '999', 'fecha' => '2026-12-07', 'hora' => '08:00:00'],
            ['empleado' => '57', 'fecha' => '0201-02-23', 'hora' => '08:00:00'],
        ]];

        config(['attendance.sync_token' => '']);
        $this->postJson(route('attendance.sync.store'), $payload, ['Authorization' => 'Bearer x'])->assertUnauthorized();
        config(['attendance.sync_token' => 'clave-secreta']);
        $this->postJson(route('attendance.sync.store'), $payload, ['Authorization' => 'Bearer otra'])->assertUnauthorized();

        $headers = ['Authorization' => 'Bearer clave-secreta'];
        $this->postJson(route('attendance.sync.store'), $payload, $headers)->assertOk()->assertJson(['received' => 4, 'stored' => 3]);
        $this->postJson(route('attendance.sync.store'), $payload, $headers)->assertOk()->assertJson(['stored' => 0]);
        $this->assertSame(2, AttendancePunch::where('personnel_id', $person->id)->count());
        $this->assertNull(AttendancePunch::where('employee_number', '999')->value('personnel_id'));
        $this->getJson(route('attendance.sync.last'), $headers)->assertOk()->assertJson(['ultima' => '2026-12-07 17:03:00']);
    }

    public function test_send_command_reads_sisad_and_posts_to_hostinger(): void
    {
        config([
            'database.connections.sisad' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'attendance.sync_url' => 'https://rv.example.com/',
            'attendance.sync_token' => 'clave',
        ]);
        $sisad = DB::connection('sisad');
        $sisad->statement("ATTACH DATABASE ':memory:' AS bd_recursos");
        $sisad->statement('CREATE TABLE bd_recursos.detalle_checador (fecha DATE, id_empleado INT, hora TIME)');
        $sisad->table('bd_recursos.detalle_checador')->insert([
            ['fecha' => '2026-12-01', 'id_empleado' => 57, 'hora' => '08:00:00'],
            ['fecha' => '2026-12-05', 'id_empleado' => 57, 'hora' => '08:02:00'],
            ['fecha' => '2026-12-05', 'id_empleado' => 57, 'hora' => '17:00:00'],
        ]);
        Http::fake([
            'rv.example.com/checador/ultima' => Http::response(['ultima' => '2026-12-04 17:00:00']),
            'rv.example.com/checador/checadas' => Http::response(['received' => 2, 'stored' => 2]),
        ]);

        $this->artisan('checador:enviar')->assertSuccessful();

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/checador/checadas')
            && $request->hasHeader('Authorization', 'Bearer clave')
            && count($request['checadas']) === 2 && $request['checadas'][0] === ['empleado' => '57', 'fecha' => '2026-12-05', 'hora' => '08:02:00']);
    }

    public function test_calculator_marks_late_absent_justified_rest_and_night_shift(): void
    {
        $onTime = $this->person('1', $this->office);
        $late = $this->person('2', $this->office);
        $absent = $this->person('3', $this->office);
        $vacation = $this->person('4', $this->office);
        $noExit = $this->person('5', $this->office);
        $noShift = $this->person('6');
        $night = $this->person('7', WorkShift::create(['name' => 'NOCHE', 'start_time' => '22:00', 'end_time' => '06:00', 'tolerance_minutes' => 5, 'rest_days' => '', 'active' => true]));

        $day = Carbon::parse('2026-12-07'); // lunes
        $this->punch($onTime, '2026-12-07 07:55:00');
        $this->punch($onTime, '2026-12-07 17:05:00');
        $this->punch($late, '2026-12-07 08:25:00');
        $this->punch($late, '2026-12-07 17:00:00');
        PersonnelCardexEntry::create(['personnel_id' => $vacation->id, 'entry_date' => '2026-12-07', 'code' => 'V']);
        $this->punch($noExit, '2026-12-07 08:00:00');
        $this->punch($noShift, '2026-12-07 09:00:00');
        $this->punch($night, '2026-12-07 22:03:00');
        $this->punch($night, '2026-12-08 06:10:00');

        $people = Personnel::with('workShift')->get();
        $rows = app(AttendanceCalculator::class)->rows($people, $day, $day)->keyBy(fn ($row) => $row['personnel']->employee_number);

        $this->assertSame('asistencia', $rows['1']['status']);
        $this->assertSame(9.17, $rows['1']['hours']);
        $this->assertSame('retardo', $rows['2']['status']);
        $this->assertSame(25, $rows['2']['late_minutes']);
        $this->assertSame('falta', $rows['3']['status']);
        $this->assertSame('justificada', $rows['4']['status']);
        $this->assertSame('incompleta', $rows['5']['status']);
        $this->assertSame('sin_turno', $rows['6']['status']);
        $this->assertSame('asistencia', $rows['7']['status']);
        $this->assertSame('2026-12-08 06:10', $rows['7']['exit']->format('Y-m-d H:i'));

        // Sábado: descanso para el turno de oficina.
        $saturday = app(AttendanceCalculator::class)->rows($people->where('employee_number', '3'), Carbon::parse('2026-12-12'), Carbon::parse('2026-12-12'));
        $this->assertSame('descanso', $saturday->first()['status']);
    }

    public function test_screens_cardex_pass_and_shift_assignment(): void
    {
        $viewer = $this->user(['ver']);
        $hr = $this->user(['ver', 'personal', 'cardex']);
        $present = $this->person('10', $this->office, 'OPERACION');
        $absent = $this->person('11', $this->office, 'OPERACION');
        $other = $this->person('12', null, 'CHARCAS');
        $this->punch($present, '2026-12-07 08:20:00');
        $this->punch($present, '2026-12-07 17:00:00');
        PersonnelCardexEntry::create(['personnel_id' => $other->id, 'entry_date' => '2026-12-07', 'code' => 'D']);

        $this->actingAs($viewer)->get(route('attendance.daily', ['fecha' => '2026-12-07']))->assertOk()
            ->assertSee('Persona N10')->assertSee('Retardo')->assertSee('Falta')->assertDontSee('</i> Pasar al cardex', false);
        $this->actingAs($viewer)->get(route('attendance.period', ['desde' => '2026-12-01', 'hasta' => '2026-12-07']))->assertOk()->assertSee('Persona N11');
        $this->actingAs($viewer)->get(route('attendance.period', ['personnel_id' => $present->id, 'desde' => '2026-12-07', 'hasta' => '2026-12-07', 'exportar' => 1]))
            ->assertOk()->assertDownload();
        $this->actingAs($viewer)->post(route('attendance.to-cardex'), ['fecha' => '2026-12-07'])->assertForbidden();

        $this->actingAs($hr)->post(route('attendance.to-cardex'), ['fecha' => '2026-12-07'])->assertRedirect();
        $this->assertSame('A', PersonnelCardexEntry::where('personnel_id', $present->id)->value('code'));
        $this->assertStringContainsString('Retardo de 20 min', PersonnelCardexEntry::where('personnel_id', $present->id)->value('notes'));
        $this->assertSame('F', PersonnelCardexEntry::where('personnel_id', $absent->id)->value('code'));
        $this->actingAs($hr)->post(route('attendance.to-cardex'), ['fecha' => '2026-12-07'])->assertRedirect();
        $this->assertSame(3, PersonnelCardexEntry::count()); // no duplica

        $this->actingAs($viewer)->post(route('attendance.shifts.store'), [])->assertForbidden();
        $this->actingAs($hr)->post(route('attendance.shifts.store'), ['name' => 'MIXTO', 'start_time' => '07:00', 'end_time' => '15:00', 'tolerance_minutes' => 15, 'rest_days' => [7], 'active' => 1])->assertRedirect();
        $mixed = WorkShift::where('name', 'MIXTO')->firstOrFail();
        $this->actingAs($hr)->post(route('attendance.shifts.assign'), ['work_shift_id' => $mixed->id, 'department' => 'CHARCAS'])->assertRedirect();
        $this->assertSame($mixed->id, $other->refresh()->work_shift_id);
        $this->actingAs($hr)->post(route('attendance.shifts.assign'), ['work_shift_id' => $mixed->id, 'personnel_ids' => [$present->id]])->assertRedirect();
        $this->assertSame($mixed->id, $present->refresh()->work_shift_id);
        $this->assertSame($this->office->id, $absent->refresh()->work_shift_id);
        $this->actingAs($viewer)->get(route('attendance.shifts'))->assertOk()->assertSee('MIXTO')->assertDontSee('Nuevo turno');

        $admin = User::create(['name' => 'Admin', 'username' => 'adm', 'password' => 'secret', 'role' => 'superadmin', 'active' => true]);
        $this->actingAs($admin)->get(route('personnel.edit', $absent))->assertOk()->assertSee('Turno (checador)')->assertSee('MIXTO');
        $this->actingAs($admin)->put(route('personnel.update', $absent), ['employee_number' => '11', 'first_name' => 'Persona', 'last_name' => 'N11', 'work_shift_id' => $mixed->id])->assertRedirect();
        $this->assertSame($mixed->id, $absent->refresh()->work_shift_id);
    }
}
