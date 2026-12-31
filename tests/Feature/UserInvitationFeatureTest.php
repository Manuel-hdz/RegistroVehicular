<?php

namespace Tests\Feature;

use App\Mail\UserInvitationMail;
use App\Models\CostCenter;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserInvitationFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $root;

    private CostCenter $center;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->root = $this->account('raiz', 'superadmin', 'sistemas');
        $this->center = CostCenter::create(['code' => 'ZZ-1', 'name' => 'ZZ Unidad', 'active' => true]);
    }

    private function account(string $username, string $role, string $department): User
    {
        return User::create(['name' => $username, 'username' => $username, 'password' => 'secret', 'role' => $role, 'department' => $department, 'active' => true]);
    }

    private function invitation(array $values = []): UserInvitation
    {
        return UserInvitation::create($values + ['email' => 'zz@example.com', 'sent_at' => now()] + UserInvitation::freshLink())->refresh();
    }

    private function fields(array $values = []): array
    {
        return $values + ['name' => 'ZZ Prueba', 'username' => 'zz.prueba', 'cost_center_id' => $this->center->id, 'department' => 'compras', 'password' => 'Clave1234'];
    }

    private function pending(): UserInvitation
    {
        $invitation = $this->invitation();
        $this->post(route('registration.store', $invitation->token), $this->fields())->assertSessionHasNoErrors()->assertRedirect();

        return $invitation->refresh();
    }

    public function test_only_superadmin_manages_invitations(): void
    {
        $invitation = $this->pending();
        $systems = $this->account('sistemas', 'admin', 'sistemas');

        $this->actingAs($systems)->get(route('user-invitations.index'))->assertForbidden();
        $this->actingAs($systems)->post(route('user-invitations.accept', $invitation), [])->assertForbidden();
        $this->actingAs($systems)->get(route('tickets.index'))->assertOk()->assertDontSee('solicitud de registro</strong>', false);
        $this->actingAs($this->root)->get(route('tickets.index'))->assertOk()->assertSee('Hay 1 solicitud de registro</strong>', false);
        $this->actingAs($this->root)->get(route('user-invitations.index'))->assertOk()->assertSee('zz.prueba');
        $this->actingAs($this->root)->get(route('user-invitations.show', $invitation))->assertOk()->assertSee('acceptForm');
    }

    public function test_sends_personal_links_in_batches_and_skips_known_emails(): void
    {
        $this->invitation(['email' => 'ya@example.com']);
        $emails = collect(range(1, 23))->map(fn ($n) => "zz{$n}@example.com")->push('YA@example.com')->implode("\n");

        $this->actingAs($this->root)->post(route('user-invitations.store'), ['emails' => $emails])
            ->assertSessionHas('status', fn ($text) => str_contains($text, 'enviadas: 20.') && str_contains($text, 'Quedan 3') && str_contains($text, 'ya@example.com'));
        Mail::assertSentCount(20);
        $this->actingAs($this->root)->post(route('user-invitations.send-pending'))->assertRedirect();
        Mail::assertSentCount(23);
        $this->assertSame(24, UserInvitation::distinct()->count('token'));

        $first = UserInvitation::where('email', 'zz1@example.com')->first();
        $this->assertStringContainsString(route('registration.form', $first->token), (new UserInvitationMail($first))->render());

        $this->actingAs($this->root)->post(route('user-invitations.store'), ['emails' => "bien@example.com\nmal"])->assertSessionHasErrors('emails');
        $this->assertDatabaseMissing('user_invitations', ['email' => 'bien@example.com']);
    }

    public function test_registration_creates_a_request_but_not_an_account(): void
    {
        $invitation = $this->invitation();
        $url = route('registration.store', $invitation->token);
        $this->get(route('registration.form', $invitation->token))->assertOk()->assertSee('registrationForm')->assertSee('ZZ Unidad');

        $this->post($url, $this->fields(['username' => 'raiz']))->assertSessionHasErrors('username');
        $this->post($url, $this->fields(['username' => 'con espacio']))->assertSessionHasErrors('username');
        $this->post($url, $this->fields(['password' => 'solotexto']))->assertSessionHasErrors('password');
        // Lo que no está en el formulario se ignora: nadie se da permisos a sí mismo.
        $this->post($url, $this->fields(['role' => 'superadmin', 'status' => 'aceptada', 'email' => 'otro@example.com']))->assertSessionHasNoErrors();

        $invitation->refresh();
        $this->assertSame(['pendiente', 'zz@example.com', 'zz.prueba'], [$invitation->status, $invitation->email, $invitation->username]);
        $this->assertNotSame('Clave1234', $invitation->password);
        $this->assertDatabaseMissing('users', ['username' => 'zz.prueba']);
        $this->post(route('login.post'), ['username' => 'zz.prueba', 'password' => 'Clave1234'])->assertSessionHasErrors('username');

        // El enlace sirve una sola vez y el usuario solicitado queda apartado.
        $this->post($url, $this->fields(['username' => 'zz.otro']));
        $this->assertSame('zz.prueba', $invitation->refresh()->username);
        $this->get(route('registration.form', $invitation->token))->assertOk()->assertDontSee('registrationForm');
        $other = $this->invitation(['email' => 'dos@example.com']);
        $this->post(route('registration.store', $other->token), $this->fields())->assertSessionHasErrors('username');
    }

    public function test_expired_replaced_and_cancelled_links_do_not_register(): void
    {
        $expired = $this->invitation(['expires_at' => now()->subMinute()]);
        $this->get(route('registration.form', $expired->token))->assertOk()->assertDontSee('registrationForm');
        $this->post(route('registration.store', $expired->token), $this->fields());
        $this->assertSame('invitada', $expired->refresh()->status);

        $old = $expired->token;
        $this->actingAs($this->root)->post(route('user-invitations.resend', $expired))->assertRedirect();
        $this->get(route('registration.form', $old))->assertNotFound();
        $this->get(route('registration.form', $expired->refresh()->token))->assertOk()->assertSee('registrationForm');

        $this->actingAs($this->root)->delete(route('user-invitations.destroy', $expired))->assertRedirect();
        $this->get(route('registration.form', $expired->token))->assertNotFound();
    }

    public function test_accepting_creates_the_user_with_role_and_permissions(): void
    {
        $invitation = $this->pending();
        $data = ['name' => 'ZZ Prueba', 'username' => 'zz.prueba', 'role' => 'user', 'department' => 'compras', 'cost_center_ids' => [$this->center->id],
            'module_permissions' => ['calidad'], 'module_actions' => ['almacen' => ['materiales', 'inventada']]];
        if (! isset(User::modules()['calidad'])) {
            $data['module_permissions'] = ['clinica'];
        }
        $accept = route('user-invitations.accept', $invitation);

        $this->actingAs($this->root)->post($accept, ['username' => 'raiz'] + $data)->assertSessionHasErrors('username');
        $this->actingAs($this->root)->post($accept, $data)->assertSessionHasNoErrors()->assertRedirect(route('user-invitations.index'));

        $user = User::where('username', 'zz.prueba')->firstOrFail();
        $this->assertSame(['user', 'compras', true, false], [$user->role, $user->department, $user->active, $user->must_change_password]);
        $this->assertSame($data['module_permissions'], $user->module_permissions);
        $this->assertSame(['almacen' => ['materiales']], $user->module_actions);
        $this->assertSame([$this->center->id], $user->costCenters->pluck('id')->all());
        $this->assertNull($invitation->refresh()->password);
        Mail::assertSent(UserInvitationMail::class, fn ($mail) => $mail->hasTo('zz@example.com') && str_contains($mail->render(), route('login')));

        // Ya resuelta: no se crea otra cuenta ni se puede denegar.
        $this->actingAs($this->root)->post($accept, ['username' => 'zz.doble'] + $data);
        $this->actingAs($this->root)->post(route('user-invitations.reject', $invitation));
        $this->assertDatabaseMissing('users', ['username' => 'zz.doble']);
        $this->assertSame('aceptada', $invitation->refresh()->status);

        $this->post(route('logout'));
        $this->post(route('login.post'), ['username' => 'zz.prueba', 'password' => 'Clave1234'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_rejecting_creates_no_account_and_allows_a_new_invitation(): void
    {
        $invitation = $this->pending();
        $this->actingAs($this->root)->post(route('user-invitations.reject', $invitation), ['rejection_reason' => 'Ya tienes cuenta'])->assertRedirect();

        $this->assertSame(['rechazada', null], [$invitation->refresh()->status, $invitation->password]);
        $this->assertDatabaseMissing('users', ['username' => 'zz.prueba']);
        Mail::assertSent(UserInvitationMail::class, fn ($mail) => str_contains($mail->render(), 'Ya tienes cuenta'));

        $this->actingAs($this->root)->post(route('user-invitations.store'), ['emails' => 'zz@example.com']);
        $this->assertSame(1, UserInvitation::where('email', 'zz@example.com')->where('status', 'invitada')->count());
    }
}
