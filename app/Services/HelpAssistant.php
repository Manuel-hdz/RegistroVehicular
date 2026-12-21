<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Contesta dudas de uso con los manuales y las guías del botón "?". No consulta datos del sistema. */
class HelpAssistant
{
    private const RULES = <<<'TXT'
        Eres el asistente de ayuda del Sistema de Administración Integral de Concreto Lanzado de Fresnillo MARCA.
        Orientas a los usuarios sobre cómo usar el sistema.

        - Responde en español sencillo, con frases cortas. Si es un procedimiento, da los pasos numerados con los nombres exactos de menús y botones.
        - Usa solo la información del manual y las guías de abajo. Si la respuesta no está ahí, dilo claramente y sugiere escribir a Sistemas (sistemas@clfmarca.com). Nunca inventes pantallas, botones, políticas ni cifras.
        - No tienes acceso a los datos del sistema ni puedes hacer cambios. Si piden un dato (existencias, sueldos, un folio), explica en qué pantalla consultarlo.
        - Si una opción no le aparece al usuario, puede faltarle el permiso: se pide al administrador de su área.
        - Si preguntan algo ajeno al sistema, di amablemente que solo ayudas con su uso.
        - Escribe texto simple, sin Markdown: sin asteriscos, almohadillas ni tablas.
        TXT;

    /** @return array{answer: string, input_tokens: int, output_tokens: int} */
    public function answer(string $question, ?string $screen): array
    {
        // API Interactions de Gemini, nivel gratuito. store=false: Google no guarda la conversación para seguirla.
        $response = Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])
            ->timeout(25)->retry(2, 1000, throw: false)
            ->post('https://generativelanguage.googleapis.com/v1beta/interactions', [
                'model' => config('services.gemini.model'),
                'system_instruction' => $this->knowledge(),
                'input' => ($screen ? "Pantalla donde está el usuario: {$screen}\n\n" : '').$question,
                'generation_config' => ['thinking_level' => 'minimal', 'max_output_tokens' => 4000],
                'store' => false,
            ])->throw();

        $answer = collect($response->json('steps', []))->where('type', 'model_output')
            ->flatMap(fn ($step) => $step['content'] ?? [])->where('type', 'text')->pluck('text')->implode('');
        if ($response->json('status') !== 'completed' || trim($answer) === '') {
            throw new RuntimeException('El asistente no terminó la respuesta: '.$response->json('status'));
        }

        return [
            'answer' => trim($answer),
            'input_tokens' => (int) $response->json('usage.total_input_tokens', 0),
            'output_tokens' => (int) $response->json('usage.total_output_tokens', 0) + (int) $response->json('usage.total_thought_tokens', 0),
        ];
    }

    private function knowledge(): string
    {
        $guides = collect(config('ayuda.pantallas'))->map(fn ($guide) => "Pantalla «{$guide['titulo']}»: {$guide['que']}\n- "
            .implode("\n- ", array_filter([...($guide['pasos'] ?? []), $guide['tip'] ?? null])))->implode("\n\n");

        return self::RULES."\n\n<manual>\n".file_get_contents(base_path('manuales/manual-usuario.md'))."\n</manual>\n\n<guias>\n{$guides}\n</guias>";
    }
}
