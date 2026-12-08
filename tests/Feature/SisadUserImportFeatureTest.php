<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SisadUserImportFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function exportFile(array $users): string
    {
        $path = tempnam(sys_get_temp_dir(), 'sisad').'.json';
        file_put_contents($path, json_encode([
            'source' => 'sisad',
            'type' => 'usuarios',
            'generated_at' => now()->toIso8601String(),
            'users' => $users,
        ]));

        return $path;
    }

    private function sampleUsers(): array
    {
        return [
            ['usuario' => 'jperez', 'nombre' => 'Juan Pérez', 'tipo_usuario' => 'Administrador', 'depto' => 'Almacén', 'activo' => 'SI', 'permisos' => []],
            ['usuario' => 'mlopez', 'nombre' => '', 'tipo_usuario' => 'usuario', 'depto' => 'Recursos Humanos', 'activo' => 'NO', 'permisos' => []],
            ['usuario' => 'topo1', 'nombre' => 'Topógrafo', 'tipo_usuario' => 'usuario', 'depto' => 'Topografia', 'activo' => 'SI', 'permisos' => []],
        ];
    }

    public function test_simulation_does_not_create_users(): void
    {
        $this->artisan('sisad:importar-usuarios', ['archivo' => $this->exportFile($this->sampleUsers())])
            ->expectsOutputToContain('Simulación')
            ->assertSuccessful();

        $this->assertDatabaseMissing('users', ['username' => 'jperez']);
    }

    public function test_apply_creates_users_without_known_password_and_maps_fields(): void
    {
        $this->artisan('sisad:importar-usuarios', ['archivo' => $this->exportFile($this->sampleUsers()), '--aplicar' => true])
            ->expectsOutputToContain('Topografia')
            ->assertSuccessful();

        $juan = User::where('username', 'jperez')->firstOrFail();
        $this->assertSame('Juan Pérez', $juan->name);
        $this->assertSame('admin', $juan->role);
        $this->assertSame('almacen', $juan->department);
        $this->assertTrue($juan->active);
        $this->assertTrue($juan->must_change_password);
        $this->assertSame('sisad', $juan->legacy_source);
        $this->assertSame('Almacén', $juan->legacy_department);
        $this->assertNotNull($juan->legacy_imported_at);
        $this->assertFalse(Hash::check('', $juan->password));
        $this->assertCount(1, $juan->costCenters);

        $maria = User::where('username', 'mlopez')->firstOrFail();
        $this->assertSame('mlopez', $maria->name);
        $this->assertSame('user', $maria->role);
        $this->assertSame('recursos humanos', $maria->department);
        $this->assertFalse($maria->active);

        $this->assertNull(User::where('username', 'topo1')->firstOrFail()->department);
        $this->assertDatabaseHas('audit_logs', ['action' => 'imported', 'subject_type' => 'users']);
    }

    public function test_import_is_repeatable_and_never_touches_existing_users(): void
    {
        $existing = User::create([
            'name' => 'Ya existe', 'username' => 'JPEREZ', 'password' => 'Original123',
            'role' => 'superadmin', 'department' => 'sistemas', 'active' => true,
        ]);
        $file = $this->exportFile($this->sampleUsers());

        $this->artisan('sisad:importar-usuarios', ['archivo' => $file, '--aplicar' => true])->assertSuccessful();
        $this->artisan('sisad:importar-usuarios', ['archivo' => $file, '--aplicar' => true])
            ->expectsOutputToContain('ya importado')
            ->assertSuccessful();

        $existing->refresh();
        $this->assertSame('superadmin', $existing->role);
        $this->assertNull($existing->legacy_source);
        $this->assertTrue(Hash::check('Original123', $existing->password));
        $this->assertSame(1, User::whereRaw('LOWER(username) = ?', ['jperez'])->count());
        $this->assertSame(1, User::where('username', 'mlopez')->count());
    }

    public function test_nobody_is_imported_as_superadmin(): void
    {
        $users = [['usuario' => 'root', 'tipo_usuario' => 'superadmin', 'depto' => 'Sistemas', 'activo' => 'SI']];

        $this->artisan('sisad:importar-usuarios', ['archivo' => $this->exportFile($users), '--aplicar' => true])->assertSuccessful();

        $this->assertSame('user', User::where('username', 'root')->firstOrFail()->role);
    }

    public function test_rejects_files_that_are_not_a_sisad_user_export(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sisad');
        file_put_contents($path, json_encode(['type' => 'otro', 'users' => []]));

        $this->artisan('sisad:importar-usuarios', ['archivo' => $path])->assertFailed();
    }
}
