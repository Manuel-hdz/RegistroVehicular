@extends('layouts.app')

@section('content')
<div class="card">
    <h2 style="margin:0 0 6px;">Asistente de ayuda</h2>
    <p style="margin:0; color:#6b7280;">Agrega al botón ? un cuadro para preguntar cómo se usa el sistema. Contesta con los manuales; no consulta ni modifica datos. Las preguntas se envían a la API de Gemini (Google) en su nivel gratuito: no tiene costo, pero Google puede usar lo que se envía para mejorar sus productos y limita cuántas preguntas acepta al día. Límite: {{ \App\Models\AssistantQuestion::DAILY_LIMIT }} por usuario al día.</p>
    @error('enabled')<p class="pill pill-warn" style="margin:10px 0 0;">{{ $message }}</p>@enderror
    @if($hasKey)
        <form method="POST" action="{{ route('assistant-settings.toggle') }}" style="display:flex; gap:12px; align-items:center; margin-top:12px; flex-wrap:wrap;">
            @csrf @method('PUT')
            <span class="pill {{ $enabled ? 'pill-ok' : 'pill-warn' }}">{{ $enabled ? 'Encendido' : 'Apagado' }}</span>
            <input type="hidden" name="enabled" value="{{ $enabled ? 0 : 1 }}">
            <button class="btn {{ $enabled ? 'btn-outline-danger' : 'btn-primary' }}" type="submit">{{ $enabled ? 'Apagar el asistente' : 'Encender el asistente' }}</button>
        </form>
    @else
        <p style="margin:12px 0 0;"><span class="pill pill-warn">Sin clave</span> Para encenderlo, agrega <code>GEMINI_API_KEY</code> al <code>.env</code> del servidor y ejecuta <code>php artisan config:clear</code>.</p>
    @endif
</div>

<div class="card" style="margin-top:12px;">
    <h3 style="margin-top:0;">Preguntas recibidas</h3>
    <p style="color:#6b7280;">Este mes: {{ number_format($monthCount) }} preguntas · {{ number_format($monthInput) }} tokens leídos · {{ number_format($monthOutput) }} tokens escritos. Lo que no supo contestar es lo que falta en los manuales.</p>
    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle" style="width:100%;">
            <thead><tr><th>Fecha</th><th>Usuario</th><th>Pantalla</th><th>Pregunta</th><th>Respuesta</th></tr></thead>
            <tbody>
                @forelse($questions as $question)
                    <tr>
                        <td style="white-space:nowrap;">{{ $question->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $question->user?->name ?? '—' }}</td>
                        <td>{{ $question->screen ?? '—' }}</td>
                        <td>{{ $question->question }}</td>
                        <td><details><summary>Ver</summary><div style="white-space:pre-line;">{{ $question->answer }}</div></details></td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center; color:#6b7280;">Todavía no hay preguntas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $questions->links() }}
</div>
@endsection
