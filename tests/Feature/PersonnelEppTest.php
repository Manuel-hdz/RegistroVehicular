<?php

namespace Tests\Feature;

use App\Models\CostCenter;
use App\Models\EquipmentCustody;
use App\Models\Part;
use App\Models\Personnel;
use App\Models\User;
use App\Models\WarehouseEntry;
use App\Models\WarehouseMaterialExit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonnelEppTest extends TestCase
{
    use RefreshDatabase;

    public function test_epp_from_warehouse_and_systems_custody_show_in_personnel_file(): void
    {
        $center = CostCenter::firstOrCreate(['code' => 'INDIRECTOS-MATRIZ'], ['name' => 'Indirectos Matriz', 'active' => true]);
        $boots = Part::create(['name' => 'Bota de seguridad', 'clave' => 'BOTA', 'unit_cost' => 900, 'active' => true, 'category' => 'Equipo de Seguridad Basico', 'unit' => 'PAR']);
        $entry = WarehouseEntry::create(['cost_center_id' => $center->id, 'entry_type' => 'Compra', 'entry_date' => now()->subDay()]);
        $entry->materials()->create(['part_id' => $boots->id, 'quantity' => 5]);

        $person = Personnel::create(['employee_number' => '77', 'first_name' => 'Ana', 'last_name' => 'Ruiz', 'department' => 'Operación', 'active' => true]);
        $other = Personnel::create(['employee_number' => '78', 'first_name' => 'Otro', 'last_name' => 'Ruiz', 'active' => true]);

        $storekeeper = User::create(['name' => 'Almacen', 'username' => 'almacen', 'password' => 'secret', 'role' => 'user',
            'department' => 'almacen', 'active' => true, 'module_actions' => ['almacen' => ['ver', 'salidas']]]);
        $storekeeper->costCenters()->sync([$center->id]);

        $wrench = Part::create(['name' => 'Llave española', 'clave' => 'LLAVE', 'unit_cost' => 90, 'active' => true, 'category' => 'Ferreteria y Herramienta']);
        $entry->materials()->create(['part_id' => $wrench->id, 'quantity' => 2]);

        // La pantalla de EPP solo ofrece equipo de seguridad, salvo que se pida todo.
        $this->actingAs($storekeeper)->get(route('warehouse.epp.create', ['cost_center_id' => $center->id, 'personnel_id' => $person->id]))
            ->assertOk()->assertSee('BOTA')->assertDontSee('LLAVE');
        $this->actingAs($storekeeper)->get(route('warehouse.epp.create', ['cost_center_id' => $center->id, 'todos' => 1]))->assertOk()->assertSee('LLAVE');

        // Solo trabajador, fecha y material: el resto del vale se llena con sus datos.
        $response = $this->actingAs($storekeeper)->post(route('warehouse.exits.store'), [
            'cost_center_id' => $center->id, 'exit_date' => now()->format('Y-m-d H:i'),
            'personnel_id' => $person->id, 'materials' => [['part_id' => $boots->id, 'quantity' => 1]],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $exit = WarehouseMaterialExit::firstOrFail();
        $this->assertSame([$person->id, 'Ana Ruiz', 'Operación', 'Entrega de EPP'], [$exit->personnel_id, $exit->responsible, $exit->department, $exit->destination]);
        $this->actingAs($storekeeper)->get($response->headers->get('Location'))->assertOk()->assertSee('Entrega de EPP')->assertSee('No. de empleado')->assertDontSee('Cuenta / Subcuenta');

        // Resguardo anterior sin liga: se encuentra por número de empleado. Uno cancelado no cuenta.
        EquipmentCustody::create(['equipment_type' => 'lampara', 'brand' => 'Wisdom', 'model' => 'KL5', 'serial_number' => 'LAMP-1',
            'assigned_at' => '2026-11-01', 'responsible' => 'Ana Ruiz', 'employee_number' => '77', 'registered_by_username' => 'sistemas', 'sign_token' => 't1']);
        EquipmentCustody::create(['equipment_type' => 'celular', 'brand' => 'Moto', 'model' => 'G', 'serial_number' => 'CEL-9',
            'assigned_at' => '2026-11-01', 'responsible' => 'Ana Ruiz', 'personnel_id' => $person->id, 'cancelled_at' => now(), 'registered_by_username' => 'sistemas', 'sign_token' => 't2']);

        $hr = User::create(['name' => 'Rrhh', 'username' => 'rrhh', 'password' => 'secret', 'role' => 'user',
            'department' => 'recursos humanos', 'active' => true, 'module_actions' => ['rrhh' => ['ver', 'personal']]]);
        $this->actingAs($hr)->get(route('personnel.index', ['personnel_id' => $person->id]))->assertOk()
            ->assertSee('Bota de seguridad')->assertSee('LAMP-1')->assertDontSee('CEL-9')->assertDontSee('Entregar EPP desde almacén');
        $this->actingAs($hr)->get(route('personnel.file-sheet', $person))->assertOk()->assertSee('Bota de seguridad')->assertSee('LAMP-1');
        $this->actingAs($hr)->get(route('personnel.index', ['personnel_id' => $other->id]))->assertOk()
            ->assertDontSee('Bota de seguridad')->assertDontSee('LAMP-1');
    }
}
