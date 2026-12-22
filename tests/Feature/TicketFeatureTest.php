<?php

namespace Tests\Feature;

use App\Models\ItService;
use App\Models\User;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketFeatureTest extends TestCase
{
    use RefreshDatabase;

    private const DATA = ['category' => 'Fallas de internet', 'cost_center' => 'Charcas', 'request' => 'No hay red', 'description' => 'En la caseta', 'urgent' => 1];

    private function user(string $username, string $department, string $role = 'user'): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => $role, 'department' => $department, 'active' => true]);
    }

    private function badge(User $user, string $route): int
    {
        return collect(Navigation::for($user))->flatMap(fn ($group) => $group['items'])->firstWhere('route', $route)['badge'];
    }

    public function test_any_user_sends_a_ticket_and_follows_the_answer(): void
    {
        Storage::fake('local');
        $guard = $this->user('caseta', 'vigilancia');
        $it = $this->user('soporte', 'sistemas', 'admin');

        $this->actingAs($guard)->get(route('tickets.index'))->assertOk();
        $this->actingAs($guard)->post(route('tickets.store'), ['attachment' => UploadedFile::fake()->create('virus.exe', 5)] + self::DATA)->assertSessionHasErrors('attachment');
        // El solicitante no decide el estado ni a nombre de quién va.
        $this->actingAs($guard)->post(route('tickets.store'), ['attachment' => UploadedFile::fake()->create('falla.pdf', 5, 'application/pdf'), 'status' => 'Resuelto', 'requester_id' => $it->id] + self::DATA)->assertSessionHasNoErrors();
        $ticket = ItService::sole();
        $this->assertSame([$guard->id, 'Pendiente', true, 'No aplica'], [$ticket->requester_id, $ticket->status, $ticket->urgent, $ticket->modality]);
        $this->assertSame([1, 0], [$this->badge($it, 'it-services.index'), $this->badge($guard, 'tickets.index')]);

        $this->actingAs($it)->get(route('it-services.index', ['tickets' => 1]))->assertOk()->assertSee('Ticket de Caseta')->assertSee('Urgente');
        $this->actingAs($it)->get(route('it-services.edit', $ticket))->assertOk()->assertSee('En la caseta')->assertSee('falla.pdf');
        $this->actingAs($it)->get(route('tickets.attachment', $ticket))->assertOk();
        $this->assertSame(0, $this->badge($it, 'it-services.index'));

        $this->actingAs($it)->post(route('it-services.progress', $ticket), ['note' => 'Se reinició la antena', 'complete' => 1])->assertSessionHasNoErrors();
        $this->assertSame(1, $this->badge($guard, 'tickets.index'));
        $this->actingAs($guard)->get(route('tickets.show', $ticket))->assertOk()->assertSee('Se reinició la antena')->assertSee('Reabrir ticket');
        $this->assertSame(0, $this->badge($guard, 'tickets.index'));

        $this->actingAs($guard)->post(route('tickets.comment', $ticket), ['note' => 'Sigue igual'])->assertSessionHasNoErrors();
        $ticket->refresh();
        $this->assertSame(['Pendiente', null, true], [$ticket->status, $ticket->closed_on, $ticket->it_unread]);

        $form = $ticket->only(['cost_center', 'category', 'request']) + ['reported_on' => today()->toDateString()];
        $this->actingAs($it)->put(route('it-services.update', $ticket), $form + ['status' => 'Pendiente'])->assertSessionHasNoErrors();
        $this->assertFalse($ticket->fresh()->requester_unread, 'Corregir un dato no es novedad para el solicitante.');
        $this->actingAs($it)->put(route('it-services.update', $ticket), $form + ['status' => 'En proceso'])->assertSessionHasNoErrors();
        $this->assertTrue($ticket->fresh()->requester_unread);
    }

    public function test_a_ticket_is_only_for_its_requester_and_systems(): void
    {
        Storage::fake('local');
        $owner = $this->user('almacen1', 'almacen');
        $other = $this->user('gerente', 'gerencia', 'admin');
        $this->actingAs($owner)->post(route('tickets.store'), ['attachment' => UploadedFile::fake()->create('falla.pdf', 5, 'application/pdf')] + self::DATA);
        $ticket = ItService::sole();

        $this->actingAs($other)->get(route('tickets.index'))->assertOk()->assertDontSee('No hay red');
        $this->actingAs($other)->get(route('tickets.show', $ticket))->assertForbidden();
        $this->actingAs($other)->get(route('tickets.attachment', $ticket))->assertForbidden();
        $this->actingAs($other)->post(route('tickets.comment', $ticket), ['note' => 'x'])->assertForbidden();
        // Un servicio que capturó Sistemas no es ticket de nadie.
        $service = ItService::create(['reported_on' => today(), 'cost_center' => 'Matriz', 'category' => 'Diseño', 'request' => 'Lona', 'modality' => 'No aplica', 'status' => 'Pendiente']);
        $this->actingAs($owner)->get(route('tickets.show', $service))->assertForbidden();
    }

    public function test_tickets_do_not_block_the_first_excel_import(): void
    {
        $this->actingAs($this->user('almacen1', 'almacen'))->post(route('tickets.store'), self::DATA);
        $this->actingAs($this->user('soporte', 'sistemas', 'admin'))->get(route('it-services.index'))->assertSee('Cargar el Excel');
    }

    public function test_menu_still_works_before_the_migration_runs(): void
    {
        $user = $this->user('almacen1', 'almacen');
        Schema::dropIfExists('systems_progress_notes');
        Schema::drop('it_services');
        $this->actingAs($user)->get(route('requisitions.create'))->assertOk();
    }
}
