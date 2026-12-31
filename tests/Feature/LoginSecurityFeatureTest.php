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

    /** Simula un equipo: sesión nueva y solo las cookies indicadas. */
    private function device(array $cookies = []): static
    {
        auth()->forgetGuards();
        session()->flush();
        session()->setId(null);
        $this->defaultCookies = $cookies;

        return $this;
    }

    private function remembered(string $password = 'password'): array
    {
        $name = auth()->guard()->getRecallerName();
        $cookie = $this->device()->login('zz-recordar', $password, ['remember' => '1'])->getCookie($name);
        $this->assertEqualsWithDelta(now()->addDays(30)->timestamp, $cookie->getExpiresTime(), 60);

        return [$name => $cookie->getValue()];
    }

    public function test_remember_me_resumes_after_the_session_expires(): void
    {
        $user = User::factory()->create(['username' => 'zz-recordar', 'active' => true]);
        $cookie = $this->remembered();
        // Dos pestañas que vuelven a la vez, cada una con sesión nueva: ninguna queda fuera.
        foreach ([1, 2] as $tab) {
            $this->device($cookie)->get(route('password.change'))->assertOk()->assertSessionMissing('session_conflict');
            $this->assertSame(session()->getId(), $user->fresh()->current_session_id);
        }
        $this->device()->get(route('password.change'))->assertRedirect(route('login'));
    }

    public function test_remember_me_ends_with_another_login_a_new_password_or_deactivation(): void
    {
        $user = User::factory()->create(['username' => 'zz-recordar', 'active' => true]);
        $old = $this->remembered();
        $new = $this->remembered();
        $this->device($old)->get(route('password.change'))->assertRedirect(route('login'));
        $this->device($new)->get(route('password.change'))->assertOk();

        User::whereKey($user->id)->update(['active' => false]);
        $this->device($new)->get(route('password.change'))->assertRedirect('/');
        User::whereKey($user->id)->update(['active' => true]);
        $this->device($new)->get(route('password.change'))->assertOk();

        $user->fresh()->update(['password' => 'otra-clave-1']);
        $this->device($new)->get(route('password.change'))->assertRedirect(route('login'));
    }

    public function test_a_replaced_session_closes_without_cancelling_the_active_device(): void
    {
        $user = User::factory()->create(['username' => 'zz-recordar', 'active' => true]);
        $active = $this->remembered();
        $this->device();
        $this->actingAs($user->fresh())->get(route('password.change'))->assertRedirect('/')->assertSessionHas('session_conflict');
        $this->device($active)->get(route('password.change'))->assertOk();
    }

    public function test_every_response_has_security_headers(): void
    {
        foreach ([route('login'), '/no-existe-zz'] as $url) {
            $response = $this->get($url)->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Permissions-Policy', 'geolocation=(), microphone=(), camera=(self)');
            $this->assertStringContainsString("default-src 'self'", $response->headers->get('Content-Security-Policy'));
        }
        $response = $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains')
            ->assertSee('name="_token"', false);
        $this->assertStringContainsString("object-src 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringNotContainsString('upgrade-insecure-requests', $response->headers->get('Content-Security-Policy'));
        $this->assertStringNotContainsString('object-src', $this->get(route('equipment-qr.manifest'))->headers->get('Content-Security-Policy'));
    }

    public function test_the_previous_login_address_still_works(): void
    {
        $this->assertSame('/login', route('login', absolute: false));
        $this->get('/registroVehicular/login')->assertStatus(307)->assertRedirect('/login');
        $this->post('/registroVehicular/login', ['username' => 'x', 'password' => 'y'])->assertStatus(307)->assertRedirect('/login');
        $this->post('/registroVehicular/logout')->assertStatus(307)->assertRedirect('/logout');
    }
}
