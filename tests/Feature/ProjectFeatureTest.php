<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, string $role, string $department, array $extra = []): User
    {
        return User::create($extra + ['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => $role, 'department' => $department, 'active' => true]);
    }

    public function test_projects_measure_progress_by_item(): void
    {
        $it = $this->user('sistemas1', 'admin', 'sistemas');
        foreach (['Documentación de procesos', 'Red de Charcas'] as $name) {
            $this->actingAs($it)->post(route('projects.store'), ['name' => $name, 'status' => 'En curso', 'due_on' => now()->subDay()->toDateString()])->assertSessionHasNoErrors();
        }
        $this->actingAs($it)->post(route('projects.store'), ['name' => 'Red de Charcas', 'status' => 'En curso'])->assertSessionHasErrors('name');
        [$docs, $net] = Project::orderBy('id')->get()->all();
        $this->assertNull($docs->progress());

        $this->actingAs($it)->post(route('projects.items.store', $docs), ['name' => 'RRHH', 'done' => 11, 'total' => 10])->assertSessionHasErrors('done');
        $this->actingAs($it)->post(route('projects.items.store', $docs), ['name' => 'RRHH', 'done' => 7, 'total' => 10])->assertSessionHasNoErrors();
        $this->actingAs($it)->post(route('projects.items.store', $docs), ['name' => 'USO', 'done' => 0, 'total' => 10])->assertSessionHasNoErrors();
        $this->actingAs($it)->post(route('projects.items.store', $docs), ['name' => 'USO', 'done' => 0, 'total' => 10])->assertSessionHasErrors('name');
        $uso = $docs->items()->where('name', 'USO')->sole();
        $this->actingAs($it)->put(route('projects.items.update', [$net, $uso]), ['name' => 'USO', 'done' => 1, 'total' => 10])->assertNotFound();
        $this->actingAs($it)->put(route('projects.items.update', [$docs, $uso]), ['name' => 'USO', 'done' => 2, 'total' => 10])->assertSessionHasNoErrors();

        $this->actingAs($it)->get(route('projects.index'))->assertSee('45%')->assertSee('Red de Charcas')->assertSee('Vencido');
        $this->actingAs($it)->get(route('projects.show', $docs))->assertOk()->assertSee('9 de 20');
        $this->actingAs($it)->delete(route('projects.items.destroy', [$docs, $uso]))->assertSessionHasNoErrors();
        $this->assertSame(70.0, $docs->fresh()->progress());
        $this->actingAs($it)->put(route('projects.update', $docs), ['name' => $docs->name, 'status' => 'Terminado'])->assertSessionHasNoErrors();
        $this->actingAs($it)->get(route('projects.index', ['estado' => 'En curso']))->assertDontSee('Documentación de procesos</strong>', false);
    }

    public function test_access_is_granted_by_module_not_tied_to_systems(): void
    {
        $project = Project::create(['name' => 'Red', 'status' => 'En curso']);
        $this->actingAs($this->user('compras1', 'admin', 'compras'))->get(route('projects.index'))->assertForbidden();

        $viewer = $this->user('auxiliar1', 'user', 'compras', ['module_actions' => ['proyectos' => ['ver']]]);
        $this->actingAs($viewer)->get(route('projects.show', $project))->assertOk()->assertDontSee('Agregar concepto');
        $this->actingAs($viewer)->post(route('projects.items.store', $project), ['name' => 'x', 'done' => 0, 'total' => 1])->assertForbidden();
        $this->assertContains('proyectos', array_column(Navigation::for($viewer), 'key'));
        $this->assertNotContains('sistemas', array_column(Navigation::for($viewer), 'key'));
        $this->actingAs($this->user('gerente', 'admin', 'gerencia'))->get(route('projects.index'))->assertOk()->assertDontSee('id="project_name"', false);
    }
}
