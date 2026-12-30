<?php

namespace Tests\Feature;

use App\Models\HrUnit;
use App\Models\JobCandidate;
use App\Models\JobProfile;
use App\Models\JobVacancy;
use App\Models\MedicalAppointment;
use App\Models\Personnel;
use App\Models\SalaryScale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecruitmentFeatureTest extends TestCase
{
    use RefreshDatabase;

    private HrUnit $charcas;

    private HrUnit $asientos;

    protected function setUp(): void
    {
        parent::setUp();
        $this->charcas = HrUnit::create(['name' => 'CHARCAS']);
        $this->asientos = HrUnit::create(['name' => 'ASIENTOS']);
    }

    private function hr(): User
    {
        return User::firstOrCreate(['username' => 'rh-admin'], ['name' => 'RH', 'password' => 'secret', 'role' => 'admin', 'department' => 'recursos humanos', 'active' => true]);
    }

    /** Usuario de una unidad: otro departamento, con permiso de captura y solo CHARCAS asignada. */
    private function unitUser(array $actions = ['ver', 'capturar']): User
    {
        $user = User::create(['name' => 'Unidad', 'username' => 'unidad'.User::count(), 'password' => 'secret', 'role' => 'user',
            'department' => 'produccion', 'active' => true, 'module_actions' => ['reclutamiento' => $actions]]);
        $this->charcas->users()->attach($user);

        return $user;
    }

    private function vacancy(HrUnit $unit, int $positions = 1): JobVacancy
    {
        return JobVacancy::create(['folio' => 'RP'.str_pad((string) (JobVacancy::count() + 1), 7, '0', STR_PAD_LEFT), 'hr_unit_id' => $unit->id, 'area' => 'Mina',
            'position' => 'Lanzador', 'positions' => $positions, 'requested_on' => today()]);
    }

    private function candidate(?JobVacancy $vacancy, array $extra = []): JobCandidate
    {
        return JobCandidate::create($extra + ['hr_unit_id' => $vacancy?->hr_unit_id ?? $this->charcas->id, 'job_vacancy_id' => $vacancy?->id,
            'first_name' => 'Luis', 'last_name' => 'Prueba', 'area' => 'Mina', 'position' => 'Lanzador'])->refresh();
    }

    private function hire(User $user, JobCandidate $candidate)
    {
        return $this->actingAs($user)->from(route('recruitment.candidates.show', $candidate))
            ->patch(route('recruitment.candidates.status', $candidate), ['status' => 'contratado', 'status_on' => today()->toDateString()]);
    }

    public function test_units_only_see_and_capture_their_own(): void
    {
        $user = $this->unitUser();
        $own = $this->vacancy($this->charcas);
        $other = $this->vacancy($this->asientos);
        $foreign = $this->candidate($other, ['first_name' => 'Ajeno']);

        $this->actingAs($user)->get(route('recruitment.vacancies.index'))->assertOk()->assertSee($own->folio)->assertDontSee($other->folio);
        $this->actingAs($user)->get(route('recruitment.candidates.show', $foreign))->assertForbidden();
        $this->actingAs($user)->get(route('recruitment.vacancies.edit', $other))->assertForbidden();
        $payload = ['hr_unit_id' => $this->asientos->id, 'area' => 'Mina', 'position' => 'Ayudante', 'positions' => 2, 'requested_on' => today()->toDateString()];
        $this->actingAs($user)->post(route('recruitment.vacancies.store'), $payload)->assertSessionHasErrors('hr_unit_id');
        $this->actingAs($user)->post(route('recruitment.vacancies.store'), ['hr_unit_id' => $this->charcas->id] + $payload)->assertRedirect(route('recruitment.vacancies.index'));
        // Capturan reclutamiento sin entrar a los expedientes, sueldos ni unidades.
        foreach (['personnel.index', 'recruitment.scales.index', 'recruitment.units.index'] as $route) {
            $this->actingAs($user)->get(route($route))->assertForbidden();
        }
        // Solo consulta.
        $this->actingAs($this->unitUser(['ver']))->post(route('recruitment.vacancies.store'), $payload)->assertForbidden();
        $this->assertCount(2, $this->actingAs($this->hr())->get(route('recruitment.candidates.index'))->viewData('units'));
    }

    public function test_vacancy_closes_when_covered_and_reopens(): void
    {
        $user = $this->unitUser();
        $vacancy = $this->vacancy($this->charcas, 2);
        [$a, $b, $c] = [$this->candidate($vacancy), $this->candidate($vacancy), $this->candidate($vacancy)];

        $this->hire($user, $a)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(['abierta', 1], [$vacancy->refresh()->status, $vacancy->pending]);
        $this->hire($user, $b)->assertRedirect();
        $vacancy->refresh();
        $this->assertSame('cubierta', $vacancy->status);
        $this->assertTrue($vacancy->closed_on->isToday());
        $this->hire($user, $c)->assertSessionHasErrors('status');

        $this->actingAs($user)->patch(route('recruitment.candidates.status', $b), ['status' => 'desistio', 'status_on' => today()->toDateString()])->assertRedirect();
        $this->assertSame(['abierta', null], [$vacancy->refresh()->status, $vacancy->closed_on]);

        // Al mover a un contratado, se recalculan las dos vacantes.
        $second = $this->vacancy($this->charcas);
        $a->refresh()->update(['job_vacancy_id' => $second->id]);
        $this->assertSame('cubierta', $second->refresh()->status);
        $this->assertSame(2, $vacancy->refresh()->pending);
    }

    public function test_candidate_capture_takes_the_vacancy_data_and_calculates_age(): void
    {
        $user = $this->unitUser();
        $vacancy = $this->vacancy($this->charcas);
        $payload = ['job_vacancy_id' => $vacancy->id, 'hr_unit_id' => $this->asientos->id, 'area' => 'Otra', 'position' => 'Otro', 'first_name' => 'José', 'last_name' => 'Ejemplo',
            'curp' => 'eejj900101hzsxxs09', 'nss' => '1234-567 8901', 'birth_date' => today()->subYears(30)->toDateString(), 'phone' => '4920000000'];
        $this->actingAs($user)->post(route('recruitment.candidates.store'), ['nss' => '123'] + $payload)->assertSessionHasErrors('nss');
        $this->actingAs($user)->post(route('recruitment.candidates.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();
        $candidate = JobCandidate::firstOrFail();
        $this->assertSame([$this->charcas->id, 'Lanzador', 'EEJJ900101HZSXXS09', '12345678901', 30],
            [$candidate->hr_unit_id, $candidate->position, $candidate->curp, $candidate->nss, $candidate->age]);
        $this->actingAs($user)->post(route('recruitment.candidates.store'), $payload)->assertSessionHasErrors('curp');
        $this->actingAs($user)->get(route('recruitment.candidates.index', ['buscar' => 'ejemplo jos']))->assertSee('José Ejemplo');
        $this->actingAs($user)->get(route('recruitment.candidates.show', $candidate))->assertOk()->assertSee('Edad: 30')->assertSee('Cartas de recomendación');
        $this->actingAs($user)->get(route('recruitment.candidates.edit', $candidate))->assertOk();
    }

    public function test_stages_and_documents_are_saved_together(): void
    {
        $user = $this->unitUser();
        $candidate = $this->candidate($this->vacancy($this->charcas));
        $stages = collect(JobCandidate::STAGES)->except('medicos')->map(fn () => ['stage_on' => null, 'result' => 'pendiente', 'notes' => null])->all();
        $stages['entrevista'] = ['stage_on' => '2026-12-28', 'result' => 'aprobado', 'notes' => 'Bien'];
        $url = route('recruitment.candidates.stages', $candidate);

        $this->actingAs($user)->put($url, ['stages' => array_replace($stages, ['filtro_1' => ['stage_on' => null, 'result' => 'aprobado']])])->assertSessionHasErrors('stages.filtro_1.stage_on');
        $this->actingAs($user)->put($url, ['stages' => $stages, 'documents' => ['semanas_cotizadas']])->assertSessionHasNoErrors()->assertRedirect();
        $candidate->refresh()->load('stages', 'medicalAppointments');
        $this->assertSame('Aprobado', $candidate->stageInfo('entrevista')[1]);
        $this->assertNull($candidate->stageInfo('filtro_1'));
        $this->assertSame(['semanas_cotizadas'], $candidate->documents_received);
        $stages['entrevista'] = ['stage_on' => null, 'result' => 'pendiente'];
        $this->actingAs($user)->put($url, ['stages' => $stages])->assertRedirect();
        $this->assertSame(0, $candidate->stages()->count());
    }

    public function test_medical_appointments_for_candidates_and_personnel(): void
    {
        $user = $this->unitUser();
        $candidate = $this->candidate($this->vacancy($this->charcas));
        $own = Personnel::create(['employee_number' => '1', 'first_name' => 'Ana', 'last_name' => 'Uno', 'cost_control_name' => 'CHARCAS', 'active' => true]);
        $other = Personnel::create(['employee_number' => '2', 'first_name' => 'Eva', 'last_name' => 'Dos', 'cost_control_name' => 'ASIENTOS', 'active' => true]);
        $date = today()->addDay()->toDateString();

        $page = $this->actingAs($user)->get(route('recruitment.exams.index', ['candidato' => $candidate->id]))->assertOk();
        $this->assertSame([$own->id], $page->viewData('people')->pluck('id')->all());
        $post = fn (string $person, string $type) => $this->actingAs($user)->post(route('recruitment.exams.store'), ['person' => $person, 'exam_type' => $type, 'scheduled_on' => $date]);
        $post('personal:'.$other->id, 'periodico')->assertSessionHasErrors('person');
        $post('candidato:'.$candidate->id, 'periodico')->assertSessionHasErrors('exam_type');
        $post('personal:'.$own->id, 'periodico')->assertSessionHasNoErrors()->assertRedirect();
        $post('candidato:'.$candidate->id, 'ingreso')->assertRedirect();

        $exam = MedicalAppointment::whereNotNull('job_candidate_id')->firstOrFail();
        $this->actingAs($user)->patch(route('recruitment.exams.update', $exam), ['status' => 'reprogramado'])->assertSessionHasErrors('new_date');
        $this->actingAs($user)->patch(route('recruitment.exams.update', $exam), ['status' => 'reprogramado', 'new_date' => today()->addDays(5)->toDateString()])->assertRedirect();
        $new = $candidate->medicalAppointments()->where('status', 'programado')->firstOrFail();
        $this->assertTrue($new->scheduled_on->isSameDay(today()->addDays(5)));
        // Rechazarlo cancela su cita pendiente, no la ya reprogramada.
        $this->actingAs($user)->patch(route('recruitment.candidates.status', $candidate), ['status' => 'rechazado', 'status_on' => today()->toDateString()])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(['cancelado', 'reprogramado'], [$new->refresh()->status, $exam->refresh()->status]);
        $this->actingAs($user)->patch(route('recruitment.exams.update', $new), ['status' => 'realizado'])->assertRedirect();
        $this->assertSame('Realizado', $candidate->refresh()->stageInfo('medicos')[1]);
        $this->actingAs($user)->get(route('recruitment.exams.index', ['estado' => 'todos', 'buscar' => 'luis']))->assertOk()->assertSee('Reprogramado');
    }

    public function test_hired_candidate_becomes_personnel_with_the_data_filled(): void
    {
        $candidate = $this->candidate($this->vacancy($this->charcas), ['curp' => 'PELL900101HZSRXS01', 'phone' => '4921112233']);
        $this->actingAs($this->hr())->get(route('personnel.create', ['candidato' => $candidate->id]))->assertNotFound();
        $this->hire($this->hr(), $candidate)->assertRedirect();
        $this->actingAs($this->hr())->get(route('recruitment.movements'))->assertOk()->assertSee('por dar de alta');
        $this->actingAs($this->hr())->get(route('personnel.create', ['candidato' => $candidate->id]))->assertOk()->assertSee('4921112233')->assertSee('PELL900101HZSRXS01');
        $this->actingAs($this->hr())->post(route('personnel.store'), ['job_candidate_id' => $candidate->id, 'employee_number' => '900', 'first_name' => 'Luis', 'last_name' => 'Prueba',
            'curp' => 'PELL900101HZSRXS01', 'cost_control_name' => 'CHARCAS', 'hire_date' => today()->toDateString(), 'active' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $person = Personnel::where('employee_number', '900')->firstOrFail();
        $this->assertSame($person->id, $candidate->refresh()->personnel_id);
        $page = $this->actingAs($this->unitUser())->get(route('recruitment.movements'))->assertOk();
        $this->assertSame([1, 0, 0], [$page->viewData('hires'), $page->viewData('exits'), $page->viewData('pending')->count()]);
        // Con expediente, su baja va en Personal.
        $this->actingAs($this->hr())->patch(route('recruitment.candidates.status', $candidate), ['status' => 'rechazado', 'status_on' => today()->toDateString()])->assertSessionHasErrors('status');
    }

    public function test_rehire_is_linked_to_the_previous_file(): void
    {
        $person = Personnel::create(['employee_number' => '50', 'first_name' => 'Luis', 'last_name' => 'Prueba', 'curp' => 'PELL900101HZSRXS01', 'active' => false]);
        $candidate = $this->candidate(null, ['curp' => 'PELL900101HZSRXS01']);
        $this->hire($this->hr(), $candidate);
        $this->actingAs($this->hr())->get(route('recruitment.candidates.show', $candidate))->assertSee('Ligar a su expediente')->assertDontSee('Dar de alta en Personal</a>', false);
        $this->actingAs($this->unitUser())->post(route('recruitment.candidates.link', $candidate))->assertForbidden();
        $this->actingAs($this->hr())->post(route('recruitment.candidates.link', $candidate))->assertRedirect();
        $this->assertSame($person->id, $candidate->refresh()->personnel_id);
    }

    public function test_reports_count_requested_hired_and_pending(): void
    {
        $vacancy = $this->vacancy($this->charcas, 3);
        $this->vacancy($this->asientos, 2);
        $this->vacancy($this->asientos, 9)->update(['status' => 'cancelada']);
        $this->hire($this->hr(), $this->candidate($vacancy));
        $this->candidate(null, ['first_name' => 'Cartera']);

        $page = $this->actingAs($this->hr())->get(route('recruitment.reports'))->assertOk();
        $this->assertSame(['requested' => 5, 'hired' => 1, 'pending' => 4], $page->viewData('total'));
        $page = $this->actingAs($this->unitUser())->get(route('recruitment.reports'))->assertOk();
        $this->assertSame(['requested' => 3, 'hired' => 1, 'pending' => 2], $page->viewData('total'));
        $this->actingAs($this->hr())->get(route('recruitment.reports', ['reporte' => 'detallado', 'unidad' => $this->charcas->id]))->assertOk()->assertSee($vacancy->folio)->assertSee('Cartera');
        $this->actingAs($this->hr())->get(route('panels.rrhh'))->assertOk()->assertSee('Personas por contratar');
        $this->actingAs($this->hr())->get(route('recruitment.index'))->assertOk();
    }

    public function test_catalogs_profiles_scales_and_units(): void
    {
        $hr = $this->hr();
        $this->actingAs($hr)->post(route('recruitment.profiles.store'), ['name' => 'Lanzador', 'area' => 'Mina', 'requirements' => 'DC-3', 'active' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $profile = JobProfile::firstOrFail();
        $this->actingAs($hr)->put(route('recruitment.profiles.update', $profile), ['name' => 'Lanzador', 'area' => 'Interior mina', 'active' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(['Interior mina', 1], [$profile->refresh()->area, JobProfile::count()]);
        $this->actingAs($hr)->get(route('recruitment.vacancies.create'))->assertOk()->assertSee('data-name="Lanzador"', false);

        $scale = ['hr_unit_id' => $this->charcas->id, 'job_profile_id' => $profile->id, 'daily_min' => 500, 'daily_max' => 400, 'effective_on' => '2027-01-01'];
        $this->actingAs($hr)->post(route('recruitment.scales.store'), $scale)->assertSessionHasErrors('daily_max');
        $this->actingAs($hr)->post(route('recruitment.scales.store'), ['daily_max' => 600] + $scale)->assertRedirect();
        $this->actingAs($hr)->post(route('recruitment.scales.store'), ['daily_max' => 700] + $scale)->assertRedirect();
        $this->assertSame(['700.00'], SalaryScale::pluck('daily_max')->all());
        $this->actingAs($hr)->get(route('recruitment.scales.index'))->assertOk()->assertSee('$700.00');

        $user = $this->unitUser();
        $this->actingAs($user)->post(route('recruitment.profiles.store'), ['name' => 'Otro'])->assertForbidden();
        $this->actingAs($user)->get(route('recruitment.profiles.index'))->assertOk()->assertDontSee('Guardar perfil');
        $this->actingAs($hr)->get(route('recruitment.units.index'))->assertOk()->assertSee('Unidad');
        $this->actingAs($hr)->put(route('recruitment.units.update', $this->asientos), ['active' => 1, 'users' => [$user->id]])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(['ASIENTOS', 'CHARCAS'], HrUnit::visibleTo($user)->pluck('name')->all());
        $this->actingAs($hr)->post(route('recruitment.units.store'), ['name' => 'PREMEZCLADO'])->assertRedirect();
    }
}
