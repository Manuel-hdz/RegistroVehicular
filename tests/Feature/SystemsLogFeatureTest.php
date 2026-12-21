<?php

namespace Tests\Feature;

use App\Models\DetectorFailure;
use App\Models\ItService;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class SystemsLogFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $it;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-21 10:00');
        $this->it = $this->user('sistemas1', 'sistemas');
    }

    private function user(string $username, string $department): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'admin', 'department' => $department, 'active' => true]);
    }

    private function failure(string $date, array $data = []): DetectorFailure
    {
        return DetectorFailure::create($data + ['failed_on' => $date, 'serial' => 'A-1', 'failure' => 'Sensor', 'status' => 'Reparado', 'cost_center' => 'Charcas']);
    }

    public function test_only_systems_can_use_it(): void
    {
        $other = $this->user('compras1', 'compras');
        foreach (['panels.sistemas', 'it-services.index', 'detector-failures.index'] as $route) {
            $this->actingAs($other)->get(route($route))->assertForbidden();
            $this->actingAs($this->it)->get(route($route))->assertOk();
        }
    }

    public function test_service_capture_sets_modality_and_requires_closing_date_when_resolved(): void
    {
        $data = ['reported_on' => '2026-12-10', 'cost_center' => 'Matriz', 'category' => 'Instalaciones', 'request' => 'Instalar cámara', 'status' => 'Resuelto'];
        $this->actingAs($this->it)->post(route('it-services.store'), $data)->assertSessionHasErrors('closed_on');
        $this->actingAs($this->it)->post(route('it-services.store'), ['closed_on' => '2026-12-11'] + $data)->assertSessionHasNoErrors();
        $service = ItService::firstOrFail();
        $this->assertSame(['REG-001', 'Presencial'], [$service->folio, $service->modality]);

        $this->actingAs($this->it)->get(route('it-services.edit', $service))->assertOk()->assertSee('Instalar cámara');
        $this->actingAs($this->it)->put(route('it-services.update', $service), ['category' => 'Solicitudes de soporte', 'modality' => 'Remota', 'status' => 'En espera'] + $data)->assertSessionHasNoErrors();
        $this->assertSame('Remota', $service->fresh()->modality);
        $this->actingAs($this->it)->get(route('it-services.index', ['estado' => 'En espera', 'buscar' => 'cámara']))->assertSee('REG-001');
        $this->actingAs($this->it)->get(route('it-services.index', ['estado' => 'Pendiente']))->assertDontSee('REG-001');
    }

    public function test_reports_get_progress_notes_and_can_be_completed(): void
    {
        $service = ItService::create(['reported_on' => today()->subDays(3), 'cost_center' => 'Matriz', 'category' => 'Fallas de internet', 'request' => 'Sin red', 'modality' => 'No aplica', 'status' => 'Pendiente']);
        $url = route('it-services.progress', $service);
        $this->actingAs($this->it)->post($url, ['new_status' => 'En proceso'])->assertSessionHasErrors('note');
        $this->actingAs($this->it)->post($url, ['note' => 'x', 'new_status' => 'Resuelto'])->assertSessionHasErrors('new_status');
        $this->actingAs($this->it)->post($url, ['note' => 'x', 'new_status' => 'En proceso', 'noted_on' => today()->subDays(4)->toDateString()])->assertSessionHasErrors('noted_on');
        $this->actingAs($this->it)->post($url, ['note' => 'Se pidió antena', 'new_status' => 'En espera', 'noted_on' => today()->subDay()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame(['En espera', null], [$service->fresh()->status, $service->fresh()->closed_on]);
        $this->actingAs($this->it)->get(route('it-services.index'))->assertSee('Se pidió antena')->assertSee('Completar');
        $this->actingAs($this->it)->get(route('it-services.edit', $service))->assertSee('Se pidió antena')->assertSee('Marcar resuelto');

        $this->actingAs($this->it)->post($url, ['complete' => 1])->assertSessionHasNoErrors();
        $this->assertSame(['Resuelto', today()->toDateString(), 2], [$service->fresh()->status, $service->fresh()->closed_on->toDateString(), $service->progressNotes()->count()]);
        $this->actingAs($this->it)->post($url, ['complete' => 1])->assertSessionHas('status', 'Servicio REG-001 ya estaba cerrado: para reabrirlo, cambia su estado en Editar.');
        $this->assertSame(2, $service->progressNotes()->count());

        $failure = $this->failure(today()->subDay()->toDateString(), ['status' => 'Pendiente']);
        $this->actingAs($this->it)->post(route('detector-failures.progress', $failure), ['complete' => 1])->assertSessionHasNoErrors();
        $this->assertSame('Reparado', $failure->fresh()->status);
        $this->actingAs($this->it)->get(route('detector-failures.index'))->assertOk()->assertSee('Marcado como completo.');
        $this->actingAs($this->it)->get(route('detector-failures.edit', $failure))->assertOk()->assertSee('Este reporte está cerrado');
        $this->actingAs($this->user('compras2', 'compras'))->post($url, ['complete' => 1])->assertForbidden();
    }

    public function test_recurrence_needs_an_earlier_repaired_failure_already_closed(): void
    {
        $this->failure('2026-11-01', ['closed_on' => '2026-11-20']);
        $open = $this->failure('2026-11-10');             // antes de cerrar la primera
        $again = $this->failure('2026-12-01');            // después
        $this->failure('2026-12-01', ['failure' => 'Alarma']);
        $this->failure('2026-12-01', ['serial' => 'B-2']);
        $this->failure('2026-10-01', ['serial' => 'C-3', 'status' => 'Pendiente']);
        $this->failure('2026-10-05', ['serial' => 'C-3']); // la anterior no se reparó

        $this->assertSame([$again->id], DetectorFailure::recurrent()->pluck('id')->all());
        $this->assertNotContains($open->id, DetectorFailure::recurrent()->pluck('id'));
        $this->actingAs($this->it)->post(route('detector-failures.store'), ['failed_on' => '2026-12-15', 'serial' => ' b-2 ', 'failure' => 'Sensor', 'status' => 'Reparado', 'cost_center' => 'Matriz'])
            ->assertSessionHas('status', 'Falla del detector B-2 registrada como reincidencia.');
        $this->actingAs($this->it)->get(route('detector-failures.index', ['reincidencias' => 1]))->assertSee('B-2')->assertDontSee('<td>C-3</td>', false);
        $this->actingAs($this->it)->get(route('detector-failures.edit', $again))->assertOk();
    }

    public function test_panel_counts_with_filters(): void
    {
        $base = ['reported_on' => '2026-12-10', 'category' => 'Solicitudes de soporte', 'request' => 'x', 'status' => 'Resuelto'];
        ItService::create($base + ['cost_center' => 'Matriz', 'modality' => 'Remota']);
        ItService::create($base + ['cost_center' => 'Matriz', 'modality' => 'Presencial']);
        ItService::create($base + ['cost_center' => 'Charcas', 'modality' => 'Remota']);
        ItService::create(['reported_on' => '2026-11-10'] + $base + ['cost_center' => 'Charcas', 'modality' => 'Remota']);
        $this->failure('2026-12-02');
        $this->failure('2026-12-03', ['status' => 'No reparable', 'serial' => 'B-2']);

        $view = $this->actingAs($this->it)->get(route('panels.sistemas'))->assertOk()->assertSee('50.0%');
        $charts = collect($view->viewData('charts'))->keyBy('title');
        $this->assertSame(['Charcas: 1 (33%)', 'Matriz: 2 (67%)'], $charts['Solicitudes de soporte por centro de costo']['labels']);
        $this->assertSame([1, 3], $charts['Solicitudes de soporte por centro de costo']['colors']);
        $this->assertSame([2, 1], $charts['Soporte por modalidad']['series']['Casos']);

        $view = $this->actingAs($this->it)->get(route('panels.sistemas', ['centro' => 'Matriz', 'modalidad' => 'Remota', 'tipo' => 'no existe']))->assertOk();
        $this->assertSame([1, 0], [$view->viewData('sections')[0][2][0]['value'], $view->viewData('sections')[1][2][0]['value']]);
    }

    /** @param array<string, array<int, array<int, string|int>>> $sheets */
    private function workbook(array $sheets): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $ns = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
        $names = $rels = '';
        $i = 0;
        foreach ($sheets as $name => $rows) {
            $i++;
            $names .= "<sheet name=\"{$name}\" sheetId=\"{$i}\" r:id=\"rId{$i}\"/>";
            $rels .= "<Relationship Id=\"rId{$i}\" Target=\"worksheets/sheet{$i}.xml\"/>";
            $xml = '';
            foreach ($rows as $r => $cells) {
                $xml .= '<row r="'.($r + 1).'">';
                foreach ($cells as $c => $value) {
                    $ref = chr(65 + $c).($r + 1);
                    $xml .= is_int($value) ? "<c r=\"{$ref}\"><v>{$value}</v></c>" : "<c r=\"{$ref}\" t=\"inlineStr\"><is><t>{$value}</t></is></c>";
                }
                $xml .= '</row>';
            }
            $zip->addFromString("xl/worksheets/sheet{$i}.xml", "<worksheet {$ns}><sheetData>{$xml}</sheetData></worksheet>");
        }
        $zip->addFromString('xl/workbook.xml', "<workbook {$ns} xmlns:r=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships\"><sheets>{$names}</sheets></workbook>");
        $zip->addFromString('xl/_rels/workbook.xml.rels', "<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\">{$rels}</Relationships>");
        $zip->addFromString('xl/sharedStrings.xml', "<sst {$ns}><si><t>x</t></si></sst>");
        $zip->close();

        return new UploadedFile($path, 'tablero.xlsx', null, null, true);
    }

    private function sheets(string $status = 'Resuelto', bool $undated = false): array
    {
        return [
            'Registro' => [['Título'], ['ID', 'Fecha', 'Centro de costo', 'Categoria', 'Falla / solicitud', 'Modalidad', 'Estado'],
                ['REG-004', 46321, 'San Martin', 'Atencion de detectores', 'Envío', '', $status],
                ['REG-005'], ...($undated ? [['REG-006', '', 'Matriz', 'Diseño', 'Flyer', '', 'Resuelto']] : [])],
            'Detectores' => [['Fecha', 'Serie', 'Falla', 'Estado', 'Centro de costo', 'Estado'], [46302, 'aruf-1', 'Sensor', 'Reparado', 'Charcas', 'Casos']],
            'Avance de procesos' => [['Departamento', 'Documentados', 'Universo estimado'], ['RRHH', 7, 10], ['Avance general', 7, 10], ['Nota']],
        ];
    }

    public function test_workbook_import_keeps_folios_and_runs_once(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->markTestSkipped('Requiere la extensión zip de PHP.');
        }
        $this->actingAs($this->it)->post(route('it-services.import'), ['file' => $this->workbook($this->sheets('Raro'))])->assertSessionHasErrors('file');
        $this->actingAs($this->it)->post(route('it-services.import'), ['file' => $this->workbook($this->sheets(undated: true))])
            ->assertSessionHasErrors(['file' => 'No se cargó nada. Falta la fecha en la hoja Registro: REG-006. Complétala en el Excel y vuelve a cargarlo.']);
        $this->assertSame([0, 0, 0], [ItService::count(), DetectorFailure::count(), Project::count()], 'Un error no deja nada a medias.');

        $this->actingAs($this->it)->post(route('it-services.import'), ['file' => $this->workbook($this->sheets())])->assertSessionHasNoErrors();
        $service = ItService::firstOrFail();
        $this->assertSame(['REG-004', 'San Martín', 'Atención de detectores', 'No aplica', '2026-10-26'],
            [$service->folio, $service->cost_center, $service->category, $service->modality, $service->reported_on->toDateString()]);
        $this->assertSame('ARUF-1', DetectorFailure::sole()->serial);
        $project = Project::sole();
        $this->assertSame(['Documentación de procesos', 70.0, 'RRHH'], [$project->name, $project->progress(), $project->items->sole()->name]);

        $this->actingAs($this->it)->post(route('it-services.import'), ['file' => $this->workbook($this->sheets())])->assertSessionHasErrors('file');
        $this->assertSame(1, ItService::count());
        $this->actingAs($this->it)->get(route('it-services.index'))->assertDontSee('Cargar el Excel');
    }
}
