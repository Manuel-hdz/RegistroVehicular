<?php

namespace Tests\Feature;

use App\Models\Commitment;
use App\Models\CommitmentMinute;
use App\Models\User;
use App\Services\CommitmentWorkbook;
use App\Support\Navigation;
use App\Support\XlsxFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommitmentFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, string $department, string $role = 'admin', array $extra = []): User
    {
        return User::create($extra + ['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => $role, 'department' => $department, 'active' => true]);
    }

    private function commitment(string $code, string $department, array $data = []): Commitment
    {
        return Commitment::create($data + ['code' => $code, 'number' => (int) substr($code, 1), 'department' => $department, 'unit' => 'Matriz; Charcas', 'status' => 'Amarillo', 'sheet_status' => 'Amarillo', 'title' => 'Tarea '.$code]);
    }

    public function test_each_area_sees_its_own_and_assignees_see_theirs(): void
    {
        $it = $this->commitment('A01', 'Sistemas');
        $health = $this->commitment('A02', 'Salud Ocupacional');
        $clerk = $this->user('auxiliar', 'compras', 'user');

        $this->actingAs($this->user('sistemas1', 'sistemas'))->get(route('commitments.index'))->assertSee('Tarea A01')->assertDontSee('Tarea A02');
        $this->actingAs(User::firstWhere('username', 'sistemas1'))->get(route('commitments.show', $health))->assertForbidden();
        $this->actingAs(User::firstWhere('username', 'sistemas1'))->get(route('commitments.minutes'))->assertForbidden();
        $this->actingAs(User::firstWhere('username', 'sistemas1'))->get(route('commitments.import'))->assertForbidden();
        $this->actingAs($this->user('gerente', 'gerencia', 'user'))->get(route('commitments.index'))->assertSee('Tarea A01')->assertSee('Tarea A02');
        $this->actingAs(User::firstWhere('username', 'gerente'))->patch(route('commitments.update', $it), ['note' => 'x'])->assertForbidden();

        $this->actingAs($clerk)->get(route('commitments.index'))->assertForbidden();
        $this->assertNotContains('compromisos', array_column(Navigation::for($clerk), 'key'));
        $it->update(['assigned_to' => $clerk->id]);
        $this->assertContains('compromisos', array_column(Navigation::for($clerk), 'key'));
        $this->actingAs($clerk)->get(route('commitments.index'))->assertSee('Tarea A01')->assertDontSee('Tarea A02');
        // El asignado registra avances, pero no mueve la fecha ni a quién le toca.
        $this->actingAs($clerk)->patch(route('commitments.update', $it), ['note' => 'Listo el cable', 'due_on' => '2030-01-01', 'assigned_to' => ''])->assertSessionHasNoErrors();
        $this->assertSame([null, $clerk->id], [$it->fresh()->due_on, $it->fresh()->assigned_to]);
        foreach (['sistemas1', 'gerente', 'auxiliar'] as $name) {
            $this->actingAs(User::firstWhere('username', $name))->get(route('panels.compromisos'))->assertOk();
        }
        $this->actingAs(User::firstWhere('username', 'gerente'))->get(route('home'))->assertRedirect(route('public.dashboard'));
    }

    public function test_progress_keeps_history_and_overdue(): void
    {
        $boss = $this->user('compras1', 'compras');
        $c = $this->commitment('A10', 'Compras');
        $url = route('commitments.update', $c);
        $this->actingAs($boss)->patch($url, ['status' => 'Amarillo', 'due_on' => '', 'assigned_to' => ''])->assertSessionHasErrors('note');
        $this->actingAs($boss)->patch($url, ['status' => 'Rojo', 'due_on' => today()->subDay()->toDateString(), 'note' => 'Sin proveedor.'])->assertSessionHasNoErrors();
        $this->assertSame('Sin proveedor. Fecha límite: '.today()->subDay()->format('d/m/Y').'. Pasa a rojo.', $c->notes()->sole()->note);
        $this->actingAs($boss)->get(route('commitments.index', ['estado' => 'vencidos']))->assertSee('Tarea A10')->assertSee('Vencido');

        $this->actingAs($boss)->patch($url, ['status' => 'Verde'])->assertSessionHasNoErrors();
        $this->assertSame([today()->toDateString(), false], [$c->fresh()->closed_on->toDateString(), $c->fresh()->isOverdue()]);
        $this->actingAs($boss)->get(route('commitments.index'))->assertDontSee('Tarea A10');
        $this->actingAs($boss)->get(route('commitments.show', $c))->assertOk()->assertSee('Pasa a verde.');
    }

    public function test_workbook_round_trip_keeps_what_was_captured_here(): void
    {
        if (! class_exists(\ZipArchive::class)) {
            $this->markTestSkipped('Falta la extensión zip.');
        }
        Storage::fake('local');
        $boss = $this->user('super1', 'sistemas', 'superadmin');
        $load = function (UploadedFile $file) use ($boss) {
            $this->actingAs($boss)->post(route('commitments.preview'), ['file' => $file])->assertOk()->assertSee('Revisar antes de cargar');

            return $this->actingAs($boss)->post(route('commitments.store'));
        };

        $first = [['A01', 'Compras', 'Matriz', 'Amarillo', 'Comprar llantas'], ['A02', 'RRHH', 'Charcas', 'Verde', 'Contratar'], ['A03', 'Sistemas', 'Matriz', 'Rojo', 'Internet']];
        $this->actingAs($boss)->post(route('commitments.preview'), ['file' => $this->workbook('19 diciembre 2026', $first)])->assertOk();
        $this->assertSame(0, Commitment::count());
        $load($this->workbook('19 diciembre 2026', $first))->assertSessionHas('status', 'Concentrado cargado: 3 nuevos, 0 actualizados y 0 cerrados.');
        $this->assertSame('2026-12-19', Commitment::firstWhere('code', 'A03')->opened_on->toDateString());
        $this->assertNull(Commitment::firstWhere('code', 'A02')->closed_on);
        $minute = CommitmentMinute::sole();
        $this->assertSame([['h' => true, 't' => 'Acuerdos generales'], ['h' => false, 't' => 'Se revisó el avance.']], $minute->lines);
        $this->actingAs($boss)->get(route('commitments.minute', $minute))->assertOk()->assertSee('Se revisó el avance.')->assertSee('Internet');

        // Avance y cierre aquí; la descarga los lleva en el mismo formato.
        $tires = Commitment::firstWhere('code', 'A01');
        $this->actingAs($boss)->patch(route('commitments.update', $tires), ['status' => 'Verde', 'note' => 'Llegaron & se montaron.'])->assertSessionHasNoErrors();
        $note = $tires->notes()->sole();
        $path = $this->actingAs($boss)->get(route('commitments.download'))->assertOk()->baseResponse->getFile()->getPathname();
        $cells = (new XlsxFile($path))->cells('Compromisos');
        $this->assertSame('Verde', $cells[7]['D']);
        $this->assertStringContainsString("Llegaron & se montaron. Pasa a verde. (S{$note->id})", $cells[7]['I']);
        $this->assertArrayNotHasKey('I', $cells[8]);

        // ChatGPT devuelve la nota, trae uno nuevo, cierra A03 y deja A01 atrasado: no se reabre.
        $this->travelTo('2026-12-21 13:00:00');
        $load($this->workbook('21 diciembre 2026', [['A01', 'Compras', 'Matriz', 'Amarillo', 'Comprar llantas', "Llegaron (S{$note->id})"], ['A03', 'Sistemas', 'Matriz', 'Verde', 'Internet'], ['A04', 'Sistemas', 'Matriz', 'Amarillo', 'Impresora']]))
            ->assertSessionHas('status', 'Concentrado cargado: 1 nuevos, 2 actualizados y 1 cerrados.');
        $this->assertSame(['Verde', 'Amarillo'], [$tires->fresh()->status, $tires->fresh()->sheet_status]);
        $this->assertSame('2026-12-21', Commitment::firstWhere('code', 'A03')->closed_on->toDateString());
        $this->assertTrue($note->fresh()->in_sheet);
        $this->assertSame(4, Commitment::count()); // A02 no venía y se conserva

        // Los dos lados cambiaron distinto: se avisa y queda el del sistema.
        $diff = app(CommitmentWorkbook::class)->compare(['rows' => ['A01' => ['status' => 'Rojo'] + Commitment::firstWhere('code', 'A01')->getAttributes()], 'minutes' => []]);
        $this->assertSame(['A01'], array_keys($diff['conflicts']));

        // Un archivo anterior o con errores no cambia nada.
        $load($this->workbook('19 diciembre 2026', $first))->assertSessionHasErrors('file');
        $this->actingAs($boss)->post(route('commitments.preview'), ['file' => $this->workbook('22 diciembre 2026', [['A01', 'Compras', 'Matriz', 'Azul', 'X']])])
            ->assertSessionHasErrors(['file' => 'No se cargó nada. Folio A01 (fila 7): el semáforo debe ser Rojo, Amarillo o Verde.']);
        $this->assertSame('Verde', $tires->fresh()->status);
    }

    /** Excel como el que genera ChatGPT: prefijo "x:" y textos en la celda. Cada fila: folio, área, unidad, semáforo, actividad y notas. */
    private function workbook(string $date, array $rows): UploadedFile
    {
        $row = fn (int $n, array $cells) => '<x:row r="'.$n.'">'.collect($cells)->map(fn ($v, $c) => '<x:c r="'.$c.$n.'" t="str"><x:v>'.e($v).'</x:v></x:c>')->implode('').'</x:row>';
        $sheet = fn (string $data) => '<x:worksheet xmlns:x="'.XlsxFile::NS.'"><x:sheetData>'.$data.'</x:sheetData></x:worksheet>';
        $data = $row(1, ['A' => 'Registro acumulado']).$row(3, ['A' => "Corte del {$date}."])
            .$row(6, array_combine(range('A', 'K'), ['ID', 'Departamento', 'Unidad', 'Semáforo', 'Actividad / compromiso', 'Responsable o seguimiento', 'Fecha o condición', 'Descripción y avances', 'Notas de esta semana', 'Referencias / evidencia', 'Fecha previa registrada']));
        foreach ($rows as $i => $r) {
            $data .= $row(7 + $i, array_filter(['A' => $r[0], 'B' => $r[1], 'C' => $r[2], 'D' => $r[3], 'E' => $r[4], 'I' => $r[5] ?? null, 'J' => 'ref']));
        }
        $minute = $row(1, ['A' => "CLF MARCA | Actualización del {$date}"]).$row(3, ['A' => 'Acuerdos generales']).$row(4, ['A' => 'Se revisó el avance.'])
            .$row(6, ['A' => 'ID', 'B' => 'Departamento']).$row(7, ['A' => end($rows)[0], 'B' => 'Sistemas']);

        $zip = new \ZipArchive;
        $zip->open($path = tempnam(sys_get_temp_dir(), 'xlsx'), \ZipArchive::OVERWRITE);
        $zip->addFromString('xl/workbook.xml', '<x:workbook xmlns:x="'.XlsxFile::NS.'" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><x:sheets><x:sheet name="Actualización" sheetId="1" r:id="a"/><x:sheet name="Compromisos" sheetId="2" r:id="b"/></x:sheets></x:workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="a" Target="/xl/worksheets/sheet1.xml"/><Relationship Id="b" Target="worksheets/sheet2.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet($minute));
        $zip->addFromString('xl/worksheets/sheet2.xml', $sheet($data));
        $zip->close();

        return new UploadedFile($path, 'Concentrado.xlsx', null, null, true);
    }
}
