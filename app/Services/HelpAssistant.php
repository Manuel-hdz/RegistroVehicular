<?php

namespace App\Services;

use Anthropic\Client;
use GuzzleHttp\Client as GuzzleClient;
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

    public function __construct(private readonly ?GuzzleClient $http = null) {}

    /** @return array{answer: string, input_tokens: int, output_tokens: int} */
    public function answer(string $question, ?string $screen): array
    {
        $client = new Client(
            apiKey: config('services.anthropic.key'),
            requestOptions: ['transporter' => $this->http ?? new GuzzleClient(['timeout' => 25]), 'maxRetries' => 1],
        );

        $message = $client->messages->create(
            model: config('services.anthropic.model'),
            maxTokens: 4000,
            outputConfig: ['effort' => 'low'],
            // El manual va en caché: las preguntas seguidas cuestan mucho menos.
            system: [['type' => 'text', 'text' => $this->knowledge(), 'cacheControl' => ['type' => 'ephemeral']]],
            messages: [['role' => 'user', 'content' => ($screen ? "Pantalla donde está el usuario: {$screen}\n\n" : '').$question]],
        );

        $answer = '';
        foreach ($message->content as $block) {
            $answer .= $block->type === 'text' ? $block->text : '';
        }
        if ($message->stopReason !== 'end_turn' || trim($answer) === '') {
            throw new RuntimeException('El asistente no terminó la respuesta: '.$message->stopReason);
        }

        $usage = $message->usage;

        return [
            'answer' => trim($answer),
            'input_tokens' => $usage->inputTokens + ($usage->cacheCreationInputTokens ?? 0) + ($usage->cacheReadInputTokens ?? 0),
            'output_tokens' => $usage->outputTokens,
        ];
    }

    private function knowledge(): string
    {
        $guides = collect(config('ayuda.pantallas'))->map(fn ($guide) => "Pantalla «{$guide['titulo']}»: {$guide['que']}\n- "
            .implode("\n- ", array_filter([...($guide['pasos'] ?? []), $guide['tip'] ?? null])))->implode("\n\n");

        return self::RULES."\n\n<manual>\n".file_get_contents(base_path('manuales/manual-usuario.md'))."\n</manual>\n\n<guias>\n{$guides}\n</guias>";
    }
}
