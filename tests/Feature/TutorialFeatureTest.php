<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Tutorials;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class TutorialFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function user(string $role, ?string $department, array $actions = []): User
    {
        return User::create(['name' => 'Ana', 'username' => 'ana'.Str::random(6), 'password' => 'secret', 'role' => $role,
            'department' => $department, 'active' => true, 'module_actions' => $actions]);
    }

    private function uploadAll(): void
    {
        foreach (array_keys(config('tutoriales.videos')) as $slug) {
            Storage::disk('local')->put(Tutorials::path($slug), '0123456789');
        }
    }

    public function test_catalog_points_to_existing_permissions_and_routes(): void
    {
        $names = collect(Route::getRoutes()->getRoutesByName())->keys();
        foreach (config('tutoriales.videos') as $slug => $tutorial) {
            if ($tutorial['permiso']) {
                [$module, $action] = $tutorial['permiso'];
                $this->assertArrayHasKey($action, config("modules.modules.{$module}.actions", []), $slug);
            }
            foreach (explode('|', $tutorial['pantallas']) as $pattern) {
                $this->assertTrue($names->contains(fn ($name) => Str::is($pattern, $name)), "{$slug}: {$pattern} no existe.");
            }
        }
    }

    public function test_each_user_sees_only_the_videos_of_their_permissions(): void
    {
        $this->uploadAll();
        $seen = fn (User $user) => array_keys(Tutorials::for($user));

        $warehouse = $this->user('user', 'almacen', ['almacen' => ['salidas']]);
        $this->assertContains('alm-01-vale-de-salida', $seen($warehouse));
        $this->assertContains('gen-02-pedir-soporte', $seen($warehouse));
        $this->assertNotContains('alm-02-recibir-un-pedido', $seen($warehouse));
        $this->assertNotContains('rh-01-alta-de-personal', $seen($warehouse));

        // Nóminas no llega por el departamento: hace falta el permiso.
        $hr = $this->user('admin', 'recursos humanos');
        $this->assertContains('rh-01-alta-de-personal', $seen($hr));
        $this->assertNotContains('rh-09-nomina-semanal', $seen($hr));
        $this->assertContains('rh-09-nomina-semanal', $seen($this->user('user', 'recursos humanos', ['nominas' => ['calcular']])));

        $guard = $this->user('user', 'vigilancia');
        $this->assertContains('vig-01-salida-y-entrada', $seen($guard));
        $this->assertNotContains('hacer-una-requisicion', $seen($guard));

        $this->actingAs($warehouse)->get(route('tutorials.index'))->assertOk()
            ->assertSee('Hacer un vale de salida')->assertDontSee('Preparar la nómina semanal')->assertDontSee('id="tutUpload"', false);
        $this->actingAs($guard)->get(route('tutorials.index'))->assertOk()->assertSee('Registrar la salida');
    }

    public function test_screens_without_a_module_permission_use_their_own_condition(): void
    {
        $this->uploadAll();
        $seen = fn (User $user) => array_keys(Tutorials::for($user));
        $assistant = $this->user('user', 'almacen');
        $boss = $this->user('admin', 'almacen');
        $systems = $this->user('user', 'sistemas');
        $root = $this->user('superadmin', 'sistemas');
        $guard = $this->user('user', 'vigilancia');

        foreach (['cfg-01-invitar-y-aceptar', 'sis-01-atender-tickets', 'gen-07-mi-equipo', 'gen-05-chat', 'cmp-01-dar-avance'] as $slug) {
            $this->assertNotContains($slug, $seen($assistant), $slug);
        }
        $this->assertContains('gen-07-mi-equipo', $seen($boss));
        $this->assertNotContains('sis-01-atender-tickets', $seen($boss));
        $this->assertContains('sis-01-atender-tickets', $seen($systems));
        $this->assertNotContains('cfg-01-invitar-y-aceptar', $seen($systems));
        $this->assertContains('cfg-01-invitar-y-aceptar', $seen($root));
        $this->assertContains('vig-02-entrada-de-visitas', $seen($guard));
        $this->assertNotContains('gen-04-directorio', $seen($guard));

        \App\Models\AppSetting::set(\App\Models\AppSetting::CHAT_ENABLED, '1');
        $this->assertContains('gen-05-chat', $seen($assistant));
        \App\Models\Commitment::create(['code' => 'X1', 'number' => 1, 'department' => 'compras', 'unit' => 'Matriz', 'title' => 'Tarea de ejemplo',
            'assigned_to' => $assistant->id, 'status' => 'Rojo', 'sheet_status' => 'Rojo']);
        $this->assertContains('cmp-01-dar-avance', $seen($assistant));
    }

    public function test_the_video_itself_checks_the_permission_and_serves_ranges(): void
    {
        $this->uploadAll();
        $this->get(route('tutorials.video', 'alm-01-vale-de-salida'))->assertRedirect(route('login'));

        $user = $this->user('user', 'almacen', ['almacen' => ['salidas']]);
        $this->actingAs($user)->get(route('tutorials.video', 'rh-09-nomina-semanal'))->assertForbidden();
        $this->actingAs($user)->get(route('tutorials.video', 'no-existe'))->assertNotFound();
        $this->actingAs($user)->get(route('tutorials.video', 'alm-01-vale-de-salida'))->assertOk()->assertHeader('Content-Type', 'video/mp4');
        $this->actingAs($user)->get(route('tutorials.video', 'alm-01-vale-de-salida'), ['Range' => 'bytes=2-4'])
            ->assertStatus(206)->assertHeader('Content-Range', 'bytes 2-4/10');
    }

    public function test_missing_videos_are_hidden_and_help_button_links_to_the_uploaded_one(): void
    {
        $user = $this->user('admin', 'almacen');
        $this->actingAs($user)->get(route('tutorials.index'))->assertOk()->assertSee('Todavía no hay videos');
        $this->actingAs($user)->get(route('tickets.index'))->assertOk()->assertDontSee('Ver video:');

        $this->uploadAll();
        $this->actingAs($user)->get(route('tickets.index'))->assertOk()
            ->assertSee('Ver video: Pedir soporte a Sistemas')->assertSee(route('tutorials.index', ['video' => 'gen-02-pedir-soporte']), false);
    }

    public function test_only_superadmin_uploads_and_the_name_must_be_in_the_catalog(): void
    {
        $file = fn (string $name, string $mime = 'video/mp4') => UploadedFile::fake()->create($name, 100, $mime);
        $this->actingAs($this->user('admin', 'almacen'))->postJson(route('tutorials.store'), ['video' => $file('gen-02-pedir-soporte.mp4')])->assertForbidden();

        $root = $this->user('superadmin', 'sistemas');
        $this->actingAs($root)->get(route('tutorials.index'))->assertOk()->assertSee('id="tutUpload"', false)->assertSee('gen-02-pedir-soporte.mp4');
        $this->postJson(route('tutorials.store'), ['video' => $file('otro.mp4')])->assertStatus(422)->assertJsonValidationErrors('video');
        $this->postJson(route('tutorials.store'), ['video' => $file('gen-02-pedir-soporte.mp4', 'text/html')])->assertStatus(422);
        $this->postJson(route('tutorials.store'), ['video' => $file('gen-02-pedir-soporte.mp4')])->assertOk()->assertJson(['titulo' => 'Pedir soporte a Sistemas']);
        Storage::disk('local')->assertExists('tutoriales/gen-02-pedir-soporte.mp4');
    }
}
