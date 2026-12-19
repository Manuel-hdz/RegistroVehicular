<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\AssistantQuestion;
use App\Services\HelpAssistant;
use App\Services\SystemAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/** Asistente de ayuda con IA del botón "?": preguntas de los usuarios y encendido por el superadministrador. */
class AssistantController extends Controller
{
    public function ask(Request $request, HelpAssistant $assistant): JsonResponse
    {
        abort_unless(AppSetting::assistantEnabled(), 403, 'El asistente está apagado.');
        $data = $request->validate([
            'question' => ['required', 'string', 'min:4', 'max:500'],
            'screen' => ['nullable', 'string', 'max:120'],
        ], attributes: ['question' => 'pregunta']);

        $today = AssistantQuestion::where('user_id', $request->user()->id)->where('created_at', '>=', today())->count();
        if ($today >= AssistantQuestion::DAILY_LIMIT) {
            return response()->json(['message' => 'Llegaste al límite de '.AssistantQuestion::DAILY_LIMIT.' preguntas por día. Escribe a Sistemas si necesitas más ayuda.'], 429);
        }

        try {
            $result = $assistant->answer($data['question'], $data['screen'] ?? null);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'El asistente no está disponible en este momento. Intenta más tarde o escribe a Sistemas.'], 503);
        }
        AssistantQuestion::create($data + $result + ['user_id' => $request->user()->id]);

        return response()->json(['answer' => $result['answer']]);
    }

    public function settings(): View
    {
        $month = AssistantQuestion::where('created_at', '>=', now()->startOfMonth());

        return view('assistant.settings', [
            'enabled' => AppSetting::assistantEnabled(),
            'hasKey' => filled(config('services.anthropic.key')),
            'monthCount' => (clone $month)->count(),
            'monthInput' => (int) (clone $month)->sum('input_tokens'),
            'monthOutput' => (int) (clone $month)->sum('output_tokens'),
            'questions' => AssistantQuestion::with('user:id,name')->latest('id')->paginate(25),
        ]);
    }

    public function toggle(Request $request): RedirectResponse
    {
        $enabled = $request->boolean('enabled');
        if ($enabled && blank(config('services.anthropic.key'))) {
            return back()->withErrors(['enabled' => 'Falta ANTHROPIC_API_KEY en el .env del servidor.']);
        }
        AppSetting::set(AppSetting::ASSISTANT_ENABLED, $enabled ? '1' : '0');
        app(SystemAudit::class)->record('updated', 'Asistente de ayuda '.($enabled ? 'encendido' : 'apagado').'.', ['subject_type' => 'app_settings']);

        return back()->with('status', 'Asistente de ayuda '.($enabled ? 'encendido.' : 'apagado.'));
    }
}
