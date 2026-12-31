@extends('layouts.app')

@section('content')
@php($end = $start->copy()->addDays(6))
<div class="card">
    <div class="page-head"><div><h2>Pre-nómina</h2><p>Incidencias de la semana del {{ $start->format('d/m/Y') }} al {{ $end->format('d/m/Y') }}, por unidad.@if($deadline) <strong>Fecha límite: {{ $deadline->format('d/m/Y H:i') }}</strong>{{ $custom ? ' (solo esta semana)' : '' }}@endif</p></div>
        <div class="page-actions">
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('presheets.index', ['semana' => $start->copy()->subWeek()->toDateString()]) }}"><i class="bi bi-chevron-left"></i> Semana anterior</a>
            @if($start->lte(today()))<a class="btn btn-sm btn-outline-secondary" href="{{ route('presheets.index', ['semana' => $start->copy()->addWeek()->toDateString()]) }}">Semana siguiente <i class="bi bi-chevron-right"></i></a>@endif
            @if(auth()->user()->canPerform('prenomina', 'configurar'))<a class="btn btn-sm btn-outline-primary" href="{{ route('presheets.settings') }}"><i class="bi bi-gear"></i> Quién captura y fecha límite</a>@endif
        </div></div>
    <div class="table-responsive"><table class="table align-middle" style="width:100%;">
        <thead><tr><th>Unidad</th><th>Estado</th><th>Trabajadores</th><th></th></tr></thead>
        <tbody>
            @forelse($units as $unit)
                @php($sheet = $sheets[$unit->id] ?? null)
                <tr>
                    <td><strong>{{ $unit->name }}</strong></td>
                    <td><span class="pill {{ $sheet?->isSent() ? 'pill-ok' : ($sheet ? 'pill-warn' : '') }}">{{ $sheet ? \App\Models\PayrollPresheet::STATUSES[$sheet->status] : 'Sin capturar' }}</span>
                        @if($deadline && ! $sheet?->isSent() && now()->gt($deadline)) <span class="pill pill-warn">Vencida</span>@elseif($deadline && $sheet?->isSent() && $sheet->submitted_at->gt($deadline)) <span class="pill">Fuera de fecha</span>@endif
                        @if($sheet?->isSent())<div class="text-soft">{{ $sheet->submitter?->name }} · {{ $sheet->submitted_at->format('d/m/Y H:i') }}</div>@endif</td>
                    <td>{{ $sheet?->entries_count ?? '—' }}</td>
                    <td><a class="btn btn-sm btn-outline-primary" href="{{ route('presheets.edit', [$unit, $start->toDateString()]) }}">{{ ! $sheet?->isSent() && auth()->user()->canPerform('prenomina', 'capturar') ? 'Capturar' : 'Ver' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty-row">No tienes unidades asignadas. Pide a Recursos Humanos que te designe en Pre-nómina.</td></tr>
            @endforelse
        </tbody>
    </table></div>
    @if($deadline && auth()->user()->canPerform('prenomina', 'configurar'))
        <form method="POST" action="{{ route('presheets.week', $start->toDateString()) }}" class="filter-bar" style="margin:16px 0 0;">@csrf @method('PUT')
            <div><label for="deadline">Fecha límite solo para esta semana</label><input id="deadline" type="datetime-local" name="deadline" value="{{ old('deadline', $custom ? $deadline->format('Y-m-d\TH:i') : '') }}"><span class="form-hint">Vacía: la de siempre.</span></div>
            <div class="filter-actions"><button class="btn btn-secondary" type="submit">Cambiar</button></div>
        </form>
    @endif
</div>
@endsection
