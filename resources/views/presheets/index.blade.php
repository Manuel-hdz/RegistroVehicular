@extends('layouts.app')

@section('content')
@php($end = $start->copy()->addDays(6))
<div class="card">
    <div class="page-head"><div><h2>Pre-nómina</h2><p>Incidencias de la semana del {{ $start->format('d/m/Y') }} al {{ $end->format('d/m/Y') }}, por unidad.</p></div>
        <div class="page-actions">
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('presheets.index', ['semana' => $start->copy()->subWeek()->toDateString()]) }}"><i class="bi bi-chevron-left"></i> Semana anterior</a>
            @if($start->lte(today()))<a class="btn btn-sm btn-outline-secondary" href="{{ route('presheets.index', ['semana' => $start->copy()->addWeek()->toDateString()]) }}">Semana siguiente <i class="bi bi-chevron-right"></i></a>@endif
        </div></div>
    <div class="table-responsive"><table class="table align-middle" style="width:100%;">
        <thead><tr><th>Unidad</th><th>Estado</th><th>Trabajadores</th><th></th></tr></thead>
        <tbody>
            @forelse($units as $unit)
                @php($sheet = $sheets[$unit->id] ?? null)
                <tr>
                    <td><strong>{{ $unit->name }}</strong></td>
                    <td><span class="pill {{ $sheet?->isSent() ? 'pill-ok' : ($sheet ? 'pill-warn' : '') }}">{{ $sheet ? \App\Models\PayrollPresheet::STATUSES[$sheet->status] : 'Sin capturar' }}</span>
                        @if($sheet?->isSent())<div class="text-soft">{{ $sheet->submitter?->name }} · {{ $sheet->submitted_at->format('d/m/Y H:i') }}</div>@endif</td>
                    <td>{{ $sheet?->entries_count ?? '—' }}</td>
                    <td><a class="btn btn-sm btn-outline-primary" href="{{ route('presheets.edit', [$unit, $start->toDateString()]) }}">{{ ! $sheet?->isSent() && auth()->user()->canPerform('prenomina', 'capturar') ? 'Capturar' : 'Ver' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty-row">No tienes unidades asignadas. Pide a Recursos Humanos que te marque en Reclutamiento › Unidades.</td></tr>
            @endforelse
        </tbody>
    </table></div>
</div>
@endsection
