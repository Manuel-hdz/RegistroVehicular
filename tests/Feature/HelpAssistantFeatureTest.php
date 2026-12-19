<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\AssistantQuestion;
use App\Models\User;
use App\Services\HelpAssistant;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpAssistantFeatureTest extends TestCase
{
    use RefreshDatabase;

    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.anthropic.key' => 'clave-de-prueba', 'services.anthropic.model' => 'claude-haiku-5-5']);
    }

    private function user(string $username, string $role = 'user'): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => $role, 'active' => true]);
    }

    private function apiReturns(Response ...$responses): void
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->sent));
        $this->app->instance(HelpAssistant::class, new HelpAssistant(new GuzzleClient(['handler' => $stack, 'http_errors' => false])));
    }

    private function reply(string $text, string $stop = 'end_turn'): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-haiku-5-5',
            'content' => [['type' => 'thinking', 'thinking' => '', 'signature' => 'x'], ['type' => 'text', 'text' => $text]],
            'stop_reason' => $stop, 'stop_sequence' => null,
            'usage' => ['input_tokens' => 30, 'cache_creation_input_tokens' => 0, 'cache_read_input_tokens' => 1000, 'output_tokens' => 50],
        ]));
    }

    public function test_answers_with_the_manual_and_saves_the_question(): void
    {
        AppSetting::set(AppSetting::ASSISTANT_ENABLED, '1');
        $this->apiReturns($this->reply('1. Abre la orden.'));
        $ana = $this->user('ana');

        $this->actingAs($ana)->postJson(route('assistant.ask'), ['question' => '¿Cómo cierro una orden?', 'screen' => 'Órdenes de trabajo'])
            ->assertOk()->assertExactJson(['answer' => '1. Abre la orden.']);

        $body = json_decode((string) $this->sent[0]['request']->getBody(), true);
        $this->assertSame('claude-haiku-5-5', $body['model']);
        $this->assertSame('low', $body['output_config']['effort']);
        $this->assertSame('ephemeral', $body['system'][0]['cache_control']['type']);
        $this->assertStringContainsString('Manual de usuario', $body['system'][0]['text']);
        $this->assertStringContainsString('Órdenes de trabajo', $body['messages'][0]['content']);
        $this->assertStringNotContainsString('Ana', json_encode($body['messages']), 'No se manda quién pregunta.');
        $this->assertDatabaseHas('assistant_questions', ['user_id' => $ana->id, 'question' => '¿Cómo cierro una orden?', 'input_tokens' => 1030, 'output_tokens' => 50]);
    }

    public function test_api_failure_and_refusal_show_a_notice_and_do_not_count(): void
    {
        AppSetting::set(AppSetting::ASSISTANT_ENABLED, '1');
        $this->apiReturns(new Response(401, ['Content-Type' => 'application/json'], '{"type":"error","error":{"type":"authentication_error","message":"bad"}}'), $this->reply('parcial', 'refusal'));
        $ana = $this->user('ana');

        foreach ([1, 2] as $ignored) {
            $this->actingAs($ana)->withoutMiddleware(\App\Http\Middleware\SingleSession::class)
                ->postJson(route('assistant.ask'), ['question' => '¿Cómo cierro una orden?'])->assertStatus(503)->assertJsonMissingPath('answer');
        }
        $this->assertCount(2, $this->sent);
        $this->assertSame(0, AssistantQuestion::count());
    }

    public function test_daily_limit_does_not_call_the_api(): void
    {
        AppSetting::set(AppSetting::ASSISTANT_ENABLED, '1');
        $this->apiReturns();
        $ana = $this->user('ana');
        foreach (range(1, AssistantQuestion::DAILY_LIMIT) as $n) {
            AssistantQuestion::create(['user_id' => $ana->id, 'question' => "Duda {$n}", 'answer' => 'x']);
        }

        $this->actingAs($ana)->postJson(route('assistant.ask'), ['question' => 'Una más'])->assertStatus(429);
        $this->assertCount(0, $this->sent);
    }

    public function test_off_by_default_and_hidden_in_the_help_panel(): void
    {
        $this->apiReturns();
        $ana = $this->user('ana');
        $this->actingAs($ana)->get(route('requisitions.create'))->assertOk()->assertSee('helpfPanel', false)->assertDontSee('id="helpfAsk"', false);
        $this->assertFalse(AppSetting::assistantEnabled());
    }

    public function test_disabled_assistant_rejects_questions(): void
    {
        $this->apiReturns();
        $this->actingAs($this->user('ana'))->postJson(route('assistant.ask'), ['question' => '¿Cómo entro?'])->assertForbidden();
        $this->assertCount(0, $this->sent);
    }

    public function test_only_superadmin_manages_it(): void
    {
        $this->actingAs($this->user('ana', 'admin'))->put(route('assistant-settings.toggle'), ['enabled' => 1])->assertForbidden();
        $this->assertFalse(AppSetting::assistantEnabled());
    }

    public function test_superadmin_turns_it_on_and_panel_shows_the_box(): void
    {
        $this->actingAs($this->user('jefe', 'superadmin'))->followingRedirects()->from(route('assistant-settings.index'))
            ->put(route('assistant-settings.toggle'), ['enabled' => 1])->assertOk()->assertSee('Encendido')->assertSee('id="helpfAsk"', false);
        $this->assertTrue(AppSetting::assistantEnabled());
    }

    public function test_cannot_be_turned_on_without_a_key(): void
    {
        config(['services.anthropic.key' => null]);
        $this->actingAs($this->user('jefe', 'superadmin'))->put(route('assistant-settings.toggle'), ['enabled' => 1])->assertSessionHasErrors('enabled');
        $this->assertFalse(AppSetting::assistantEnabled());
    }
}
