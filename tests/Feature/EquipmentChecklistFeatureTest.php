<?php

namespace Tests\Feature;

use App\Models\ChecklistItem;
use App\Models\EquipmentChecklist;
use App\Models\MeterReading;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentChecklistFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, array $actions): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => 'mantenimiento', 'active' => true, 'module_actions' => ['mantenimiento' => $actions]]);
    }

    public function test_missing_equipment_is_grouped_by_prefix(): void
    {
        foreach (['XTRAIL', 'PLA SAN MARTIN', 'CLF002', 'CLF001', 'MT 001', 'SC-03', 'BMC001'] as $identifier) {
            Vehicle::create(['identifier' => $identifier, 'meter_type' => 'horas', 'active' => true]);
        }

        $response = $this->actingAs($this->user('consulta', ['ver']))->get(route('checklists.index'))->assertOk()
            ->assertSee('<details class="equipment-group" open>', false);
        $this->assertSame(['BMC' => ['BMC001'], 'CLF' => ['CLF001', 'CLF002'], 'MT' => ['MT 001'], 'SC' => ['SC-03'], 'Otros' => ['PLA SAN MARTIN', 'XTRAIL']],
            $response->viewData('missingGroups')->map(fn ($group) => $group->pluck('identifier')->all())->all());
    }

    public function test_operator_checklist_from_the_qr_page(): void
    {
        $viewer = $this->user('consulta', ['ver']);
        $operator = $this->user('operador', ['ver', 'checklist']);
        $chief = $this->user('jefe', ['ver', 'reparaciones', 'preventivo']);
        $scoop = Vehicle::create(['identifier' => 'SC-03', 'family' => 'SCOOP', 'meter_type' => 'horas', 'availability' => 'available', 'active' => true]);
        $truck = Vehicle::create(['identifier' => 'CF-01', 'family' => 'CAMION', 'meter_type' => 'km', 'active' => true]);
        MeterReading::create(['vehicle_id' => $scoop->id, 'read_on' => '2026-12-01', 'reading' => 1200]);
        // El catálogo inicial viene de la migración; un punto solo para camiones no se le pide al scoop.
        ChecklistItem::create(['name' => 'Caja de volteo', 'family' => 'CAMION', 'position' => 99]);
        $items = ChecklistItem::forVehicle($scoop);
        $this->assertSame(14, $items->count());
        $brakes = $items->firstWhere('name', 'Frenos de servicio y estacionamiento');
        $lights = $items->firstWhere('name', 'Luces y torreta');

        $this->actingAs($viewer)->get(route('equipment-qr.show', 'SC-03'))->assertOk()->assertSee('Todavía no se hace el checklist de hoy')->assertDontSee('Hacer checklist');
        $this->actingAs($viewer)->get(route('checklists.create', 'SC-03'))->assertForbidden();
        $this->actingAs($operator)->get(route('equipment-qr.show', 'SC-03'))->assertOk()->assertSee('Checklist diario pendiente');
        $this->actingAs($viewer)->get(route('equipment-qr.show', 'SC-03'))->assertDontSee('Checklist diario pendiente');
        $this->actingAs($operator)->get(route('checklists.create', 'sc-03'))->assertOk()->assertSee('Frenos de servicio')->assertDontSee('Caja de volteo');

        $all = $items->mapWithKeys(fn ($i) => [$i->id => 'ok'])->all();
        // Falta un punto, falla sin comentario y lectura menor: no se guarda nada.
        $this->actingAs($operator)->post(route('checklists.store', $scoop), ['answers' => array_slice($all, 1, null, true)])->assertSessionHasErrors('answers');
        $this->actingAs($operator)->post(route('checklists.store', $scoop), ['answers' => [$lights->id => 'falla'] + $all])->assertSessionHasErrors('comments');
        $this->actingAs($operator)->post(route('checklists.store', $scoop), ['answers' => $all, 'meter_reading' => 1100])->assertSessionHasErrors('meter_reading');
        $this->assertSame(0, EquipmentChecklist::count());

        // Todo bien con lectura y foto: alimenta el preventivo.
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->actingAs($operator)->post(route('checklists.store', $scoop), ['answers' => $all, 'photo' => \Illuminate\Http\UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf')])->assertSessionHasErrors('photo');
        $this->actingAs($operator)->post(route('checklists.store', $scoop), ['answers' => $all, 'meter_reading' => 1210,
            'photo' => \Illuminate\Http\UploadedFile::fake()->image('equipo.jpg', 800, 600)])->assertRedirect();
        $first = EquipmentChecklist::sole();
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($first->photo_path);
        $this->actingAs($viewer)->get(route('checklists.photo', $first))->assertOk();
        $this->actingAs($viewer)->get(route('checklists.show', $first))->assertSee(route('checklists.photo', $first));
        $this->assertSame(1210.0, (float) $scoop->meterReadings()->max('reading'));
        $this->assertSame('available', $scoop->refresh()->availability);
        $this->actingAs($operator)->get(route('equipment-qr.show', 'SC-03'))->assertOk()->assertDontSee('Checklist diario pendiente');

        // Falla crítica: el equipo queda no disponible y el jefe abre la orden con las fallas.
        $this->actingAs($operator)->post(route('checklists.store', $scoop), ['answers' => [$brakes->id => 'falla', $lights->id => 'falla'] + $all,
            'comments' => [$brakes->id => 'No detiene en pendiente', $lights->id => 'Torreta fundida']])->assertRedirect();
        $bad = EquipmentChecklist::latest('id')->first();
        $this->assertSame([2, true], [$bad->failures, $bad->critical_failure]);
        $this->assertSame('unavailable', $scoop->refresh()->availability);
        $this->assertStringContainsString('Frenos de servicio', $scoop->maintenance_note);

        $this->actingAs($viewer)->get(route('checklists.index'))->assertOk()->assertSee('Falla crítica')->assertSee('CF-01');
        $this->actingAs($operator)->post(route('checklists.work-order', $bad))->assertForbidden();
        $this->actingAs($chief)->post(route('checklists.work-order', $bad))->assertRedirect();
        $repair = \App\Models\Repair::sole();
        $this->assertStringContainsString('No detiene en pendiente', $repair->reported_issue);
        $this->assertSame(2, $repair->activities()->count());
        $this->actingAs($chief)->post(route('checklists.work-order', $bad))->assertRedirect(route('repairs.show', $repair));
        $this->assertSame(1, \App\Models\Repair::count());
        $this->actingAs($chief)->get(route('checklists.show', $bad))->assertOk()->assertSee($repair->folio);

        // Catálogo: solo quien tiene preventivo agrega o desactiva puntos.
        $this->actingAs($operator)->post(route('checklists.items.store'), ['name' => 'Bocina'])->assertForbidden();
        $this->actingAs($chief)->patch(route('checklists.items.toggle', $lights))->assertRedirect();
        $this->assertSame(13, ChecklistItem::forVehicle($scoop)->count());
    }
}
