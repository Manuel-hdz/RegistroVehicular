<?php

namespace Database\Seeders;

use App\Models\CostCenter;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class InitialSeeder extends Seeder
{
    public function run(): void
    {
        // Users
        $superAdmin = $this->initialUser('SuperAdmin', 'Super Admin', 'superadmin', 'sistemas');
        $administrator = $this->initialUser('admin', 'Administrador', 'admin', 'gerencia');
        $warehouseUser = $this->initialUser('usuario', 'Usuario', 'user', 'almacen');

        $defaultCostCenterId = CostCenter::where('code', 'INDIRECTOS-MATRIZ')->value('id');
        if ($defaultCostCenterId) {
            foreach ([$superAdmin, $administrator, $warehouseUser] as $user) {
                $user->costCenters()->syncWithoutDetaching([$defaultCostCenterId]);
            }
        }

        // Vehicles
        Vehicle::updateOrCreate(['plate' => 'ABC-123'], [
            'identifier' => 'CLF130',
            'model' => 'Toyota Hylux',
            'year' => 2024,
            'active' => true,
        ]);

        Vehicle::updateOrCreate(['plate' => 'XYZ-987'], [
            'identifier' => 'Sedán',
            'model' => 'VW Vento',
            'year' => 2019,
            'active' => true,
        ]);

        // Drivers
        Driver::updateOrCreate(['name' => 'Juan Pérez'], [
            'employee_number' => 'E001',
            'license' => 'A',
            'license_expires_at' => now()->addYears(2)->toDateString(),
            'active' => true,
        ]);

        Driver::updateOrCreate(['name' => 'María López'], [
            'employee_number' => 'E002',
            'license' => 'B',
            'license_expires_at' => now()->addYears(2)->toDateString(),
            'active' => true,
        ]);
    }

    /** El repositorio es público: la contraseña se genera al crear la cuenta y solo se muestra en la consola. */
    private function initialUser(string $username, string $name, string $role, string $department): User
    {
        $password = Str::password(16, symbols: false);
        $user = User::firstOrCreate(['username' => $username], [
            'name' => $name,
            'password' => Hash::make($password),
            'role' => $role,
            'department' => $department,
            'active' => true,
            'must_change_password' => true,
        ]);

        if ($user->wasRecentlyCreated) {
            $this->command?->warn("Cuenta {$username} creada. Contraseña temporal: {$password}");
        }

        return $user;
    }
}
