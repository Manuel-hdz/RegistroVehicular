<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkPermit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkPermitFeatureTest extends TestCase
{
    use RefreshDatabase;

    private const SIGNATURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private function user(string $username, string $role = 'admin', array $actions = []): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => $role, 'department' => 'seguridad industrial', 'active' => true, 'module_actions' => $actions]);
    }

    private function payload(array $extra = [], string $answer = 'si'): array
    {
        $answers = array_map(fn ($points) => array_fill(0, count($points), $answer), WorkPermit::CHECKLIST);

        return $extra + ['types' => ['confinado'], 'place' => 'Taller', 'description' => 'Limpieza de tolva', 'supervisor' => 'Juan', 'workers' => ['Ana', '', 'Luis'],
            'starts_at' => now()->toDateTimeString(), 'ends_at' => now()->addHours(4)->toDateTimeString(), 'answers' => $answers];
    }

    public function test_permit_is_authorized_only_when_complete_and_then_closed(): void
    {
        Storage::fake('local');
        $boss = $this->user('jefe');
        $this->actingAs($boss)->get(route('safety.permits.create'))->assertOk();
        $this->actingAs($boss)->post(route('safety.permits.store'), $this->payload(['types' => []]))->assertSessionHasErrors('types');
        $this->actingAs($boss)->post(route('safety.permits.store'), $this->payload(['workers' => ['Ana']], 'no'))->assertSessionHasNoErrors();
        $permit = WorkPermit::sole();
        $this->assertStringStartsWith('PT'.now()->format('my'), $permit->folio);
        // Solo la lista general y la del tipo elegido.
        $this->assertSame(['general', 'confinado'], array_values(array_unique(array_column($permit->checklist, 'group'))));
        $authorize = fn () => $this->actingAs($boss)->from(route('safety.permits.show', $permit))->patch(route('safety.permits.authorize', $permit), ['signature' => self::SIGNATURE]);
        $authorize()->assertSessionHasErrors('permit');
        $this->assertCount(2, $permit->blockers()); // puntos en "No" y una sola persona

        $this->actingAs($boss)->put(route('safety.permits.update', $permit), $this->payload())->assertSessionHasNoErrors();
        $this->actingAs($boss)->patch(route('safety.permits.authorize', $permit), ['signature' => 'x'])->assertSessionHasErrors('signature');
        $this->actingAs($boss)->get(route('safety.permits.print', $permit))->assertSee('NO VÁLIDO PARA TRABAJAR');
        $authorize()->assertSessionHasNoErrors();
        $this->assertSame(['autorizado', $boss->id], [$permit->fresh()->status, $permit->fresh()->authorized_by]);
        Storage::disk('local')->assertExists($permit->fresh()->signature_path);
        $this->actingAs($boss)->get(route('safety.permits.print', $permit))->assertOk()->assertDontSee('NO VÁLIDO PARA TRABAJAR');

        // Autorizado ya no se edita ni se autoriza otra vez.
        $this->actingAs($boss)->put(route('safety.permits.update', $permit), $this->payload(['place' => 'Otro']))->assertStatus(409);
        $authorize()->assertStatus(409);

        $this->travel(5)->hours();
        $this->actingAs($boss)->get(route('safety.permits.index', ['estado' => 'vencido', 'tipo' => 'confinado']))->assertSee($permit->folio)->assertSee('Vencido sin cerrar');
        $this->actingAs($boss)->get(route('panels.seguridad'))->assertOk();
        $this->actingAs($boss)->patch(route('safety.permits.close', $permit))->assertSessionHasErrors('safe');
        $this->actingAs($boss)->patch(route('safety.permits.close', $permit), ['safe' => 1, 'closing_photo' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasNoErrors();
        $this->assertSame('cerrado', $permit->fresh()->status);
        $this->actingAs($boss)->get(route('safety.permits.photo', $permit))->assertOk();
        $this->actingAs($boss)->patch(route('safety.permits.cancel', $permit), ['reason' => 'x'])->assertStatus(409);
    }

    public function test_preparing_and_authorizing_are_separate_permissions(): void
    {
        Storage::fake('local');
        $clerk = $this->user('auxiliar', 'user', ['seguridad' => ['ver', 'permisos']]);
        $this->actingAs($clerk)->post(route('safety.permits.store'), $this->payload())->assertSessionHasNoErrors();
        $permit = WorkPermit::sole();
        $this->actingAs($clerk)->get(route('safety.permits.show', $permit))->assertOk()->assertDontSee('data-sign-pad aria-label', false);
        $this->actingAs($clerk)->patch(route('safety.permits.authorize', $permit), ['signature' => self::SIGNATURE])->assertForbidden();
        $reader = $this->user('lector', 'user', ['seguridad' => ['ver']]);
        $this->actingAs($reader)->get(route('safety.permits.create'))->assertForbidden();
        $this->actingAs($reader)->patch(route('safety.permits.cancel', $permit), ['reason' => 'x'])->assertForbidden();
        $this->actingAs($clerk)->patch(route('safety.permits.cancel', $permit), ['reason' => 'Lluvia'])->assertSessionHasNoErrors();
        $this->assertSame('cancelado', $permit->fresh()->status);
    }
}
