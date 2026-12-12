@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Pendientes de seguridad</h2>
            <p>Anomalías sin corregir y acciones sin cumplir. Primero lo que vence antes.</p>
        </div>
    </div>

    <form method="GET" class="filter-bar">
        <div><label for="q">Buscar</label><input id="q" name="q" value="{{ request('q') }}" placeholder="Responsable, área o descripción"></div>
        <label class="check-inline"><input type="checkbox" name="vencidos" value="1" @checked(request()->boolean('vencidos'))> Solo vencidos</label>
        <div class="filter-actions">
            <button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Filtrar</button>
            @if(request()->hasAny(['q', 'vencidos']))<a class="btn btn-link" href="{{ route('safety.pending') }}">Limpiar</a>@endif
        </div>
    </form>

    <h3 class="section-title"><i class="bi bi-signpost-2"></i> Anomalías de recorridos ({{ $findings->count() }})</h3>
    <div class="table-responsive">
        <table class="table align-middle" style="width:100%">
            <thead><tr><th>Recorrido</th><th>Área / lugar</th><th style="min-width:200px;">Anomalía</th><th>Responsable</th><th>Compromiso</th>@if($canCloseFindings)<th>Corrección</th>@endif</tr></thead>
            <tbody>
                @forelse($findings as $f)
                    <tr>
                        <td style="white-space:nowrap;"><a href="{{ route('safety.inspections.show', $f->inspection) }}">{{ $f->inspection->folio }}</a><br><small>{{ $f->inspection->inspected_on->format('d/m/Y') }}</small></td>
                        <td>{{ collect([$f->area, $f->place])->filter()->unique()->implode(' · ') ?: '—' }}</td>
                        <td>{{ $f->finding }}<div>@include('safety.partials.photo', ['side' => 'anomalia'])</div></td>
                        <td>{{ $f->responsible ?? '—' }}</td>
                        <td style="white-space:nowrap;">@include('safety.partials.due', ['date' => $f->due_on])</td>
                        @if($canCloseFindings)<td>@include('safety.partials.close-finding')</td>@endif
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">Sin anomalías pendientes.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h3 class="section-title" style="margin-top:20px;"><i class="bi bi-list-check"></i> Acciones de accidentes e incidentes ({{ $actions->count() }})</h3>
    <div class="table-responsive">
        <table class="table align-middle" style="width:100%">
            <thead><tr><th>Informe</th><th>Área</th><th>Acción</th><th>Responsable</th><th>Compromiso</th>@if($canCompleteActions)<th></th>@endif</tr></thead>
            <tbody>
                @forelse($actions as $a)
                    <tr>
                        <td style="white-space:nowrap;"><a href="{{ route('safety.incidents.show', $a->incident) }}">{{ $a->incident->folio }}</a><br><small>{{ $a->incident->occurred_at->format('d/m/Y') }}</small></td>
                        <td>{{ $a->incident->area ?? '—' }}</td>
                        <td>{{ $a->action }}</td>
                        <td>{{ $a->responsible ?? '—' }}</td>
                        <td style="white-space:nowrap;">@include('safety.partials.due', ['date' => $a->due_on])</td>
                        @if($canCompleteActions)<td><form method="POST" action="{{ route('safety.actions.complete', $a) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-check2"></i> Cumplida</button></form></td>@endif
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">Sin acciones pendientes.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
