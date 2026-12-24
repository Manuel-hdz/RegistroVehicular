<?php

namespace Tests\Feature;

use App\Models\Personnel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonnelFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_store_extended_personnel_information(): void
    {
        $admin = User::create([
            'name' => 'Admin RRHH',
            'username' => 'admin-rrhh-personal',
            'password' => 'secret',
            'role' => 'admin',
            'department' => 'rrhh',
            'active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('personnel.store'), [
            'employee_number' => 'RH-501',
            'first_name' => 'Ana',
            'last_name' => 'Martinez',
            'middle_name' => 'Lopez',
            'marital_status' => 'Casado(a)',
            'sex' => 'Femenino',
            'birth_date' => '1992-08-14',
            'account_number' => '1234567890',
            'account_type' => 'Nomina',
            'active' => '1',
        ]);

        $personnel = Personnel::firstOrFail();

        $response->assertRedirect(route('personnel.index', ['personnel_id' => $personnel->id]));
        $this->assertSame('Casado(a)', $personnel->marital_status);
        $this->assertSame('Femenino', $personnel->sex);
        $this->assertSame('1992-08-14', optional($personnel->birth_date)->format('Y-m-d'));
        $this->assertSame('1234567890', $personnel->account_number);
        $this->assertSame('Nomina', $personnel->account_type);
    }

    public function test_personnel_is_filtered_by_cost_center_and_department(): void
    {
        $admin = User::create(['name' => 'Admin', 'username' => 'admin-filtros', 'password' => 'secret', 'role' => 'admin', 'department' => 'rrhh', 'active' => true]);
        $person = fn (string $number, string $center, ?string $department, bool $active = true) => Personnel::create(['employee_number' => $number,
            'first_name' => 'P'.$number, 'last_name' => 'Ruiz', 'cost_control_name' => $center, 'department' => $department, 'active' => $active]);
        $outside = $person('1', 'CHARCAS', 'MINA');
        $person('2', 'CHARCAS', 'TALLER');
        $person('3', 'ASIENTOS', 'TALLER');
        $person('4', 'CHARCAS', 'TALLER', false);
        $person('5', 'BACIS', null, false);
        $list = fn (array $query) => $this->actingAs($admin)->get(route('personnel.index', $query))->assertOk();
        $numbers = fn (array $query) => $list($query)->viewData('personnelList')->pluck('employee_number')->sort()->values()->all();

        $this->assertSame(['1', '2', '3'], $numbers([]));
        $this->assertSame(['1', '2'], $numbers(['centro' => 'CHARCAS']));
        $this->assertSame(['2', '3'], $numbers(['departamento' => 'TALLER']));
        $this->assertSame(['2'], $numbers(['centro' => 'CHARCAS', 'departamento' => 'TALLER']));
        $this->assertSame(['2', '4'], $numbers(['centro' => 'CHARCAS', 'departamento' => 'TALLER', 'estado' => 'todos']));
        $this->assertSame(['ASIENTOS', 'CHARCAS'], $list([])->viewData('filterOptions')['centro']->all());

        // El elegido queda fuera del filtro: se abre el primero de la lista. Sin resultados, avisa y conserva el filtro.
        $this->assertSame('2', $list(['departamento' => 'TALLER', 'centro' => 'CHARCAS', 'personnel_id' => $outside->id])->viewData('selectedPersonnel')->employee_number);
        $list(['centro' => 'BACIS'])->assertSee('No hay personal para mostrar con este filtro.')->assertViewHas('filtered', true)
            ->assertSee('<option value="BACIS" selected', false);
        $list(['centro' => ['x']])->assertViewHas('filtered', false);
    }

    public function test_admin_can_update_pending_vacation_days(): void
    {
        $admin = User::create([
            'name' => 'Admin RRHH',
            'username' => 'admin-rrhh-update',
            'password' => 'secret',
            'role' => 'admin',
            'department' => 'rrhh',
            'active' => true,
        ]);

        $personnel = Personnel::create([
            'employee_number' => 'RH-777',
            'first_name' => 'Laura',
            'last_name' => 'Campos',
            'active' => true,
            'pending_vacation_days' => 0,
        ]);

        $response = $this->actingAs($admin)->put(route('personnel.update', $personnel), [
            'employee_number' => 'RH-777',
            'first_name' => 'Laura',
            'last_name' => 'Campos',
            'pending_vacation_days' => 12,
            'active' => '1',
        ]);

        $response->assertRedirect(route('personnel.index', ['personnel_id' => $personnel->id]));
        $this->assertSame(12, $personnel->fresh()->pending_vacation_days);
    }

    public function test_admin_must_provide_rehire_date_when_reactivating_personnel(): void
    {
        $admin = User::create([
            'name' => 'Admin RRHH',
            'username' => 'admin-rrhh-reactivate',
            'password' => 'secret',
            'role' => 'admin',
            'department' => 'rrhh',
            'active' => true,
        ]);

        $personnel = Personnel::create([
            'employee_number' => 'RH-888',
            'first_name' => 'Jose',
            'last_name' => 'Lopez',
            'active' => false,
            'hire_date' => '2020-01-15',
            'terminated_at' => '2026-02-28',
        ]);

        $response = $this->actingAs($admin)->patch(route('personnel.reactivate', $personnel), [
            'rehire_date' => '2026-03-20',
        ]);

        $response->assertRedirect(route('personnel.index', ['personnel_id' => $personnel->id]));
        $this->assertTrue($personnel->fresh()->active);
        $this->assertNull($personnel->fresh()->terminated_at);
        $this->assertSame('2026-03-20', optional($personnel->fresh()->hire_date)->format('Y-m-d'));
    }
}
