@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Informe {{ $incident->folio }} <span class="pill {{ $incident->type === 'accidente' ? 'pill-danger' : 'pill-info' }}">{{ \App\Models\SafetyIncident::TYPES[$incident->type] ?? $incident->type }}</span></h2>
            <p>{{ $incident->occurred_at->format('d/m/Y H:i') }}{{ $incident->shift ? ' · '.(\App\Models\Repair::SHIFTS[$incident->shift] ?? $incident->shift) : '' }}</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('safety.incidents.index') }}"><i class="bi bi-arrow-left"></i> Informes</a>
            @if($canEdit)<a class="btn btn-primary" href="{{ route('safety.incidents.edit', $incident) }}"><i class="bi bi-pencil"></i> Editar</a>@endif
        </div>
    </div>

    <dl class="info-list">
        <div><dt>Área</dt><dd>{{ collect([$incident->area, $incident->place])->filter()->implode(' · ') ?: '—' }}</dd></div>
        <div><dt>Equipo</dt><dd>@if($incident->vehicle)<a href="{{ route('service-orders.equipment', $incident->vehicle) }}">{{ $incident->vehicle->identifier }}</a>@else — @endif</dd></div>
        <div><dt>Persona involucrada</dt><dd>{{ $incident->injured_name ?? '—' }}{{ $incident->injured_position ? ' ('.$incident->injured_position.')' : '' }}</dd></div>
        <div><dt>Informó</dt><dd>{{ $incident->reported_by ?? '—' }}</dd></div>
        <div style="grid-column:1 / -1;"><dt>Actividad</dt><dd>{{ $incident->activity ?? '—' }}</dd></div>
        <div style="grid-column:1 / -1;"><dt>Descripción</dt><dd style="white-space:pre-line;">{{ $incident->description }}</dd></div>
        <div style="grid-column:1 / -1;"><dt>Lesión</dt><dd style="white-space:pre-line;">{{ $incident->injury ?? '—' }}</dd></div>
        <div style="grid-column:1 / -1;"><dt>Causas</dt><dd style="white-space:pre-line;">{{ $incident->causes ?? '—' }}</dd></div>
        @if($incident->notes)<div style="grid-column:1 / -1;"><dt>Observaciones</dt><dd style="white-space:pre-line;">{{ $incident->notes }}</dd></div>@endif
    </dl>
</div>

<div class="card">
    <h3 class="section-title"><i class="bi bi-list-check"></i> Acciones preventivas y correctivas</h3>
    <div class="table-responsive">
        <table class="table align-middle" style="width:100%">
            <thead><tr><th>Acción</th><th>Responsable</th><th>Compromiso</th><th>Estado</th></tr></thead>
            <tbody>
                @forelse($incident->actions as $a)
                    <tr>
                        <td>{{ $a->action }}</td>
                        <td>{{ $a->responsible ?? '—' }}</td>
                        <td>@if($a->done_on){{ $a->due_on?->format('d/m/Y') ?? '—' }}@else @include('safety.partials.due', ['date' => $a->due_on]) @endif</td>
                        <td style="white-space:nowrap;">
                            @if($a->done_on)
                                <span class="pill pill-ok">Cumplida {{ $a->done_on->format('d/m/Y') }}</span>
                            @elseif($canEdit)
                                <form method="POST" action="{{ route('safety.actions.complete', $a) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-check2"></i> Cumplida</button></form>
                            @else
                                <span class="pill pill-warn">Pendiente</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-row">Sin acciones registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
