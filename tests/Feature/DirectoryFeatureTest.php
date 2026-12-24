<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DirectoryFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $department = 'almacen'): User
    {
        return User::create(['name' => 'Ana Ruiz', 'username' => 'ana-'.$department, 'password' => 'secret', 'role' => 'user',
            'department' => $department, 'active' => true]);
    }

    public function test_without_credentials_shows_setup_notice(): void
    {
        config(['services.microsoft_graph' => ['tenant_id' => null, 'client_id' => null, 'client_secret' => null]]);
        Http::fake();

        $this->actingAs($this->user())->get(route('directory.index'))->assertOk()->assertSee('Falta conectar con Microsoft 365');
        Http::assertNothingSent();
    }

    public function test_lists_active_members_with_paging_search_and_cache(): void
    {
        config(['services.microsoft_graph' => ['tenant_id' => 'tenant', 'client_id' => 'app', 'client_secret' => 'secret']]);
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => 'tok']),
            'graph.microsoft.com/v1.0/users?*' => Http::response(['value' => [
                ['displayName' => 'Luis Pérez', 'mail' => 'Luis.Perez@clfmarca.com', 'jobTitle' => 'Jefe de almacén', 'department' => 'Almacén',
                    'businessPhones' => ['493 123 4567'], 'mobilePhone' => null, 'userType' => 'Member'],
                ['displayName' => 'Invitado Externo', 'mail' => 'x@otra.com', 'userType' => 'Guest', 'businessPhones' => []],
                ['displayName' => 'Sala de juntas', 'mail' => null, 'userType' => 'Member', 'businessPhones' => []],
            ], '@odata.nextLink' => 'https://graph.microsoft.com/v1.0/next-page']),
            'graph.microsoft.com/v1.0/next-page' => Http::response(['value' => [
                ['displayName' => 'Marta Gómez', 'mail' => 'marta@clfmarca.com', 'department' => 'Clínica', 'businessPhones' => [],
                    'mobilePhone' => '+52 493 765 4321', 'userType' => 'Member'],
            ]]),
        ]);
        $user = $this->user();

        $this->actingAs($user)->get(route('directory.index'))->assertOk()
            ->assertSee('luis.perez@clfmarca.com')->assertSee('data-copy="luis.perez@clfmarca.com"', false)->assertSee('tel:4931234567', false)
            ->assertSee('tel:+524937654321', false)->assertSee('teams.microsoft.com/l/chat/0/0?users=marta%40clfmarca.com', false)
            ->assertSee('outlook.office.com/mail/deeplink/compose?to=marta%40clfmarca.com', false)
            ->assertDontSee('Invitado Externo')->assertDontSee('Sala de juntas')->assertSee('2 de 2 contactos');

        $this->actingAs($user)->get(route('directory.index', ['q' => 'gomez']))->assertOk()
            ->assertSee('Marta Gómez')->assertDontSee('Luis Pérez');

        Http::assertSentCount(3); // la segunda visita sale de la caché
        $this->actingAs($user)->get(route('directory.index', ['actualizar' => 1]))->assertOk();
        Http::assertSentCount(3); // solo Sistemas puede forzar la recarga
    }

    public function test_graph_error_is_shown_without_breaking_the_page(): void
    {
        config(['services.microsoft_graph' => ['tenant_id' => 'tenant', 'client_id' => 'app', 'client_secret' => 'mal']]);
        Http::fake(['login.microsoftonline.com/*' => Http::response(['error_description' => 'AADSTS7000215: secreto inválido'], 401)]);

        $this->actingAs($this->user())->get(route('directory.index'))->assertOk()->assertSee('Avisa a Sistemas')->assertDontSee('AADSTS');
        $this->actingAs($this->user('sistemas'))->get(route('directory.index'))->assertOk()->assertSee('AADSTS7000215');
    }
}
