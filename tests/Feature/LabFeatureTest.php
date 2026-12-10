<?php

namespace Tests\Feature;

use App\Models\LabSample;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LabFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, string $department, array $actions = []): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => 'user',
            'department' => $department, 'active' => true, 'module_actions' => $actions ? ['laboratorio' => $actions] : null]);
    }

    public function test_sample_breaks_and_due_list(): void
    {
        $lab = $this->user('lab1', 'laboratorio', ['ver', 'capturar']);
        $this->actingAs($this->user('compras1', 'compras'))->get(route('lab.index'))->assertForbidden();
        $this->actingAs($this->user('gerente', 'gerencia'))->get(route('lab.create'))->assertForbidden();

        $this->actingAs($lab)->post(route('lab.store'), ['location' => 'Nivel 390', 'cast_on' => now()->subDays(7)->toDateString(), 'mix' => 'FC=250 S',
            'design_strength' => 250, 'diameter' => 7])->assertRedirect();
        $sample = LabSample::firstOrFail();
        $this->assertSame('PBM'.now()->subDays(7)->format('my').'001', $sample->folio);

        // A los 7 días toca la ruptura (la de 3 días también, ya vencida).
        $this->actingAs($lab)->get(route('lab.index'))->assertOk()->assertSee('Rupturas por hacer')->assertSee('7 días')->assertSee('Hoy');

        $this->actingAs($lab)->post(route('lab.breaks.store', $sample), ['age_days' => 7, 'tested_on' => now()->subDays(8)->toDateString(), 'load_kg' => 5000])
            ->assertSessionHasErrors('tested_on');
        $this->actingAs($lab)->post(route('lab.breaks.store', $sample), ['age_days' => 7, 'tested_on' => now()->toDateString(), 'load_kg' => 8680])
            ->assertSessionHas('status', fn ($s) => str_contains($s, '225.5 kg/cm²') && str_contains($s, '90.2%'));
        $this->actingAs($lab)->get(route('lab.show', $sample))->assertOk()->assertSee('225.5')->assertSee('38.48 cm²');
        $this->actingAs($lab)->get(route('lab.index'))->assertDontSee('Hoy');
    }

    public function test_sisad_import_is_repeatable(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'lb');
        file_put_contents($path, json_encode(['type' => 'laboratorio',
            'samples' => [
                ['id' => 'NIVEL-390; SAN JAIME-14', 'prueba' => 'PBM1212020', 'mezcla' => 'FC=250 S', 'tipo' => 'OBRA DE ZARPEO', 'ubicacion' => 'NIVEL-390; SAN JAIME',
                    'numero' => '14', 'colado' => '2012-11-15', 'revenimiento' => 19.5, 'fc' => 250, 'diametro' => 7],
                ['id' => 'REBAJE 3065-03', 'prueba' => null, 'mezcla' => 'DMV-1000', 'tipo' => '', 'ubicacion' => 'REBAJE 3065', 'numero' => '03',
                    'colado' => '2012-12-23', 'revenimiento' => 0, 'fc' => 250, 'diametro' => 7],
            ],
            'breaks' => [
                ['prueba' => 'PBM1212020', 'edad' => 14, 'fecha' => '2012-11-29', 'carga' => 4310, 'observaciones' => ''],
                ['prueba' => 'PBM1212020', 'edad' => 28, 'fecha' => '2012-12-13', 'carga' => 8680, 'observaciones' => 'CARECE DE RESISTENCIA'],
            ]]));

        $this->artisan('sisad:importar-laboratorio', ['archivo' => $path])->assertSuccessful();
        $this->assertSame(0, LabSample::count());
        $this->artisan('sisad:importar-laboratorio', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        $this->artisan('sisad:importar-laboratorio', ['archivo' => $path, '--aplicar' => true])->assertSuccessful();
        unlink($path);

        $this->assertSame(['PBM1212020', 'PBM1212021'], LabSample::orderBy('folio')->pluck('folio')->all());
        $sample = LabSample::where('folio', 'PBM1212020')->firstOrFail();
        $this->assertSame(2, $sample->breaks()->count());
        $this->assertEqualsWithDelta(90.2, $sample->breaks->last()->percent($sample), 0.1);
    }
}
