<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\ChatConversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $username, string $role = 'user', string $department = 'almacen'): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => $role,
            'department' => $department, 'module_permissions' => [], 'module_actions' => []]);
    }

    public function test_superadmin_turns_chat_on_and_users_message_with_unread_counts(): void
    {
        Storage::fake('local');
        $admin = $this->user('jefe', 'superadmin', 'sistemas');
        $ana = $this->user('ana');
        $beto = $this->user('beto', 'user', 'vigilancia');

        // Apagado por defecto: nadie entra, ni el superadmin.
        $this->actingAs($ana)->get(route('chat.index'))->assertForbidden();
        $this->actingAs($ana)->get(route('chat-settings.index'))->assertForbidden();

        $this->actingAs($admin)->put(route('chat-settings.toggle'), ['enabled' => 1])->assertRedirect();
        $this->assertTrue(AppSetting::chatEnabled());

        $this->actingAs($ana)->post(route('chat.direct'), ['user_id' => $beto->id])->assertRedirect();
        $conversation = ChatConversation::firstOrFail();
        $this->actingAs($ana)->post(route('chat.direct'), ['user_id' => $beto->id]);
        $this->assertSame(1, ChatConversation::count(), 'La conversación directa se reutiliza.');

        $this->actingAs($ana)->postJson(route('chat.send', $conversation), ['body' => 'Hola Beto'])->assertOk();
        $this->actingAs($ana)->postJson(route('chat.send', $conversation), [
            'attachment' => UploadedFile::fake()->image('foto.jpg'),
        ])->assertOk();
        $this->actingAs($ana)->postJson(route('chat.send', $conversation), [])->assertUnprocessable();

        $this->actingAs($beto)->getJson(route('chat.unread'))->assertJson(['unread' => 2]);
        $this->actingAs($beto)->getJson(route('chat.conversations', ['personas' => 1]))->assertOk()
            ->assertJsonPath('unread', 2)->assertJsonPath('conversations.0.title', 'Ana')->assertJsonPath('conversations.0.unread', 2)
            ->assertJsonPath('people.0.name', 'Ana');
        $this->actingAs($beto)->get(route('directory.index'))->assertOk()->assertSee('id="chatfLauncher"', false);
        $this->actingAs($ana)->getJson(route('chat.unread'))->assertJson(['unread' => 0]);
        $this->actingAs($beto)->getJson(route('chat.poll', [$conversation, 'despues' => 0]))
            ->assertOk()->assertJsonPath('last_id', $conversation->messages()->max('id'));
        $this->actingAs($beto)->getJson(route('chat.unread'))->assertJson(['unread' => 0]);
        $this->actingAs($beto)->get(route('chat.show', $conversation))->assertOk()->assertSee('Hola Beto');
        $photo = $conversation->messages()->whereNotNull('attachment_path')->firstOrFail();
        $this->actingAs($beto)->get(route('chat.attachment', $photo))->assertOk();
        $this->assertDatabaseMissing('audit_logs', ['description' => 'GET chat.unread']);

        // Quien no participa no lee ni descarga.
        $carla = $this->user('carla');
        $this->actingAs($carla)->get(route('chat.show', $conversation))->assertForbidden();
        $this->actingAs($carla)->get(route('chat.attachment', $photo))->assertForbidden();

        // Grupo y salida del grupo.
        $this->actingAs($carla)->post(route('chat.groups.store'), ['name' => 'Almacén', 'members' => [$ana->id]])->assertRedirect();
        $group = ChatConversation::where('is_group', true)->firstOrFail();
        $this->assertSame(2, $group->participants()->count());
        $this->actingAs($ana)->delete(route('chat.leave', $group))->assertRedirect(route('chat.index'));
        $this->actingAs($ana)->get(route('chat.show', $group))->assertForbidden();

        // Deshabilitar a una persona y apagar el chat para todos.
        $this->actingAs($admin)->patch(route('chat-settings.users'), ['shown' => [$ana->id, $beto->id], 'enabled' => [$ana->id]])->assertRedirect();
        $this->actingAs($beto->refresh())->get(route('chat.index'))->assertForbidden();
        $this->actingAs($ana)->post(route('chat.direct'), ['user_id' => $beto->id])->assertSessionHasErrors('user_id');
        $this->actingAs($admin)->put(route('chat-settings.toggle'), ['enabled' => 0]);
        $this->actingAs($ana)->get(route('chat.index'))->assertForbidden();
        $this->actingAs($ana)->get(route('directory.index'))->assertOk()->assertDontSee('id="chatfLauncher"', false);
    }
}
