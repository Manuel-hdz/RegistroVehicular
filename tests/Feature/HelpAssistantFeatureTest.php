<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\AssistantQuestion;
use App\Models\User;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HelpAssistantFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => 'clave-de-prueba', 'services.gemini.model' => 'gemini-3.5-flash-lite']);
    }

    private function user(string $username, string $role = 'user'): User
    {
        return User::create(['name' => ucfirst($username), 'username' => $username, 'password' => 'secret', 'role' => $role, 'active' => true]);
    }

    private function apiReturns(PromiseInterface ...$responses): void
    {
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence($responses)]);
    }

    private function reply(string $text, string $status = 'completed'): PromiseInterface
    {
        return Http::response([
            'id' => 'v1_x', 'object' => 'interaction', 'model' => 'gemini-3.5-flash-lite', 'status' => $status,
            'steps' => [['type' => 'thought'], ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => $text]]]],
            'usage' => ['total_input_tokens' => 1030, 'total_output_tokens' => 40, 'total_thought_tokens' => 10, 'total_tokens' => 1080],
        ]);
    }

    private function sentCount(): int
    {
        return count(Http::recorded());
    }

    public function test_answers_with_the_manual_and_saves_the_question(): void
    {
        AppSetting::set(AppSetting::ASSISTANT_ENABLED, '1');
        $this->apiReturns($this->reply('1. Abre la orden.'));
        $ana = $this->user('ana');

        $this->actingAs($ana)->postJson(route('assistant.ask'), ['question' => '¿Cómo cierro una orden?', 'screen' => 'Órdenes de trabajo'])
            ->assertOk()->assertExactJson(['answer' => '1. Abre la orden.']);

        Http::assertSent(function (Request $request) {
            $this->assertSame('https://generativelanguage.googleapis.com/v1beta/interactions', $request->url());
            $this->assertSame('clave-de-prueba', $request->header('x-goog-api-key')[0]);
            $this->assertSame('gemini-3.5-flash-lite', $request['model']);
            $this->assertFalse($request['store']);
            $this->assertStringContainsString('Manual de usuario', $request['system_instruction']);
            $this->assertStringContainsString('Órdenes de trabajo', $request['input']);
            $this->assertStringNotContainsString('Ana', $request['input'], 'No se manda quién pregunta.');

            return true;
        });
        $this->assertDatabaseHas('assistant_questions', ['user_id' => $ana->id, 'question' => '¿Cómo cierro una orden?', 'input_tokens' => 1030, 'output_tokens' => 50]);
    }

    public function test_api_failure_and_refusal_show_a_notice_and_do_not_count(): void
    {
        AppSetting::set(AppSetting::ASSISTANT_ENABLED, '1');
        $this->apiReturns(...[...array_fill(0, 3, Http::response(['error' => ['code' => 429, 'status' => 'RESOURCE_EXHAUSTED']], 429)), $this->reply('parcial', 'incomplete')]);
        $ana = $this->user('ana');

        foreach ([1, 2] as $ignored) {
            $this->actingAs($ana)->withoutMiddleware(\App\Http\Middleware\SingleSession::class)
                ->postJson(route('assistant.ask'), ['question' => '¿Cómo cierro una orden?'])->assertStatus(503)->assertJsonMissingPath('answer');
        }
        $this->assertSame(4, $this->sentCount(), 'Reintenta 2 veces el error y no reintenta la respuesta incompleta.');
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
        $this->assertSame(0, $this->sentCount());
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
        $this->assertSame(0, $this->sentCount());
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
        config(['services.gemini.key' => null]);
        $this->actingAs($this->user('jefe', 'superadmin'))->put(route('assistant-settings.toggle'), ['enabled' => 1])->assertSessionHasErrors('enabled');
        $this->assertFalse(AppSetting::assistantEnabled());
    }
}
