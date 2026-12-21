{{-- Acciones de la lista. Recibe: $report, $edit, $action (rutas) y $label. --}}
<div class="table-actions">
    <a href="{{ $edit }}">Editar</a>
    @unless($report->isClosed())
        <a href="{{ $edit }}">Avance</a>
        <form method="POST" action="{{ $action }}" onsubmit="return confirm('¿Marcar {{ $label }} como {{ mb_strtolower($report::COMPLETED) }} con fecha de hoy?');">
            @csrf
            <input type="hidden" name="complete" value="1">
            <button class="btn btn-secondary btn-sm" type="submit" style="padding:4px 8px; min-height:0;">Completar</button>
        </form>
    @endunless
</div>
