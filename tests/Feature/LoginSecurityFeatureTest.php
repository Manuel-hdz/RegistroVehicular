<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginSecurityFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.timebox_duration' => 0]);
    }

    private function login(string $username, string $password, array $extra = [])
    {
        return $this->post(route('login.post'), compact('username', 'password') + $extra);
    }

    public function test_sixth_failed_attempt_is_rejected_until_the_window_passes(): void
    {
        User::factory()->create(['username' => 'zz-limite', 'active' => true]);
        for ($i = 0; $i < 5; $i++) {
            $this->login($i % 2 ? 'ZZ-Limite' : 'zz-limite', 'mala')->assertRedirect();
        }
        $this->login('zz-limite', 'password')->assertStatus(429)->assertHeader('Retry-After')
            ->assertSee('Demasiados intentos')->assertSee('value="zz-limite"', false);
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'login_failed', 'description' => 'Acceso rechazado: demasiados intentos.']);
        $this->login('otro-usuario', 'mala')->assertRedirect();

        $this->travel(61)->seconds();
        $this->login('zz-limite', 'password')->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_twenty_failures_in_an_hour_are_the_limit(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->login('zz-hora', 'mala')->assertRedirect();
            $this->travel(61)->seconds();
        }
        $this->login('zz-hora', 'mala')->assertStatus(429)->assertSee('minutos');
    }

    public function test_messages_do_not_reveal_which_users_exist(): void
    {
        User::factory()->create(['username' => 'zz-inactivo', 'active' => false]);
        $this->login('zz-no-existe', 'mala')->assertSessionHasErrors(['username' => 'Credenciales inválidas.']);
        $this->login('zz-inactivo', 'mala')->assertSessionHasErrors(['username' => 'Credenciales inválidas.']);
        $this->login('zz-inactivo', 'password')->assertSessionHasErrors(['username' => 'Usuario bloqueado. Contacte a sistemas.']);
        $this->assertGuest();
    }

    public function test_session_changes_on_login_and_ends_on_logout(): void
    {
        $user = User::factory()->create(['username' => 'zz-sesion', 'active' => true]);
        $this->get(route('login'));
        $before = session()->getId();
        $this->login('zz-sesion', 'password', ['remember' => '1'])->assertRedirect()->assertCookie(auth()->guard()->getRecallerName());
        $this->assertNotSame($before, session()->getId());
        $this->assertAuthenticatedAs($user);
        $token = csrf_token();
        $this->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();
        $this->assertNotSame($token, csrf_token());
    }

    public function test_every_response_has_security_headers(): void
    {
        foreach ([route('login'), '/no-existe-zz'] as $url) {
            $response = $this->get($url)->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Permissions-Policy', 'geolocation=(), microphone=(), camera=(self)');
            $this->assertStringContainsString("default-src 'self'", $response->headers->get('Content-Security-Policy'));
        }
        $this->get('https://localhost/registroVehicular/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }
}
