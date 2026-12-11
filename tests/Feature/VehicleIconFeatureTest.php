<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleIconFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_icon_is_chosen_from_the_list_when_registering_a_unit(): void
    {
        $user = User::factory()->create(['active' => true, 'role' => 'superadmin', 'department' => 'sistemas']);
        $this->actingAs($user)->get(route('vehicles.create'))->assertOk()->assertSee('Según la familia')->assertSee('Robot lanzador')
            ->assertSee('value="scoop"', false);

        $this->post(route('vehicles.store'), ['identifier' => 'SC-01', 'family' => 'SCOOP', 'vtype' => 'inventado', 'active' => 1])->assertSessionHasErrors('vtype');
        $this->post(route('vehicles.store'), ['identifier' => 'SC-01', 'family' => 'SCOOP', 'vtype' => 'robot', 'active' => 1])->assertRedirect();
        $this->assertSame('robot', Vehicle::where('identifier', 'SC-01')->value('vtype'));

        // Sin elegir ícono, manda la familia.
        $this->post(route('vehicles.store'), ['identifier' => 'SC-02', 'family' => 'SCOOP', 'vtype' => '', 'active' => 1])->assertRedirect();
        $this->assertSame('scoop', Vehicle::where('identifier', 'SC-02')->first()->iconType());
    }
}
