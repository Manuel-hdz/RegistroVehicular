@extends('layouts.app')

@section('content')
@php($user = auth()->user())
<div class="card">
    <div class="page-head">
        <div>
            <h2>Compromisos</h2>
            <p>{{ $user->canPerform('compromisos') ? 'Todas las áreas.' : 'Los de tu área y los que tienes asignados.' }}@if($cut) Última minuta: {{ \Illuminate\Support\Carbon::parse($cut)->format('d/m/Y') }}.@endif</p>
        </div>
        @if($user->canPerform('compromisos', 'administrar'))<a class="btn btn-primary" href="{{ route('commitments.import') }}"><i class="bi bi-upload"></i> Cargar concentrado</a>@endif
    </div>

    <div class="stat-grid" style="margin-bottom:16px;">
        @foreach($tiles as $label => [$value, $state])
            <a class="stat-tile {{ $value && $label !== 'Abiertos' ? 'warn' : '' }}" href="{{ route('commitments.index', array_filter(['estado' => $state, 'area' => request('area'), 'unidad' => request('unidad')])) }}"><small>{{ $label }}</small><strong>{{ number_format($value) }}</strong></a>
        @endforeach
    </div>

    <form method="GET" class="form-grid" style="margin-bottom:12px;">
        <div><label for="buscar">Buscar</label><input id="buscar" name="buscar" value="{{ request('buscar') }}" placeholder="Folio, actividad o responsable"></div>
        <div>
            <label for="area">Área</label>
            <select id="area" name="area"><option value="">Todas</option>@foreach($areas as $o)<option @selected(request('area') === $o)>{{ $o }}</option>@endforeach</select>
        </div>
        <div>
            <label for="unidad">Unidad</label>
            <select id="unidad" name="unidad"><option value="">Todas</option>@foreach(\App\Models\Commitment::UNITS as $o)<option @selected(request('unidad') === $o)>{{ $o }}</option>@endforeach</select>
        </div>
        <div>
            <label for="estado">Mostrar</label>
            <select id="estado" name="estado">
                @foreach(['' => 'Abiertos', 'Rojo' => 'Rojos', 'Amarillo' => 'Amarillos', 'Verde' => 'Verdes', 'vencidos' => 'Vencidos', 'sin_fecha' => 'Sin fecha límite', 'todos' => 'Todos'] as $key => $label)
                    <option value="{{ $key }}" @selected((string) request('estado') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="mios">Asignación</label>
            <select id="mios" name="mios"><option value="">De cualquiera</option><option value="1" @selected(request()->boolean('mios'))>Asignados a mí</option></select>
        </div>
        <div style="align-self:end;"><button class="btn btn-secondary" type="submit">Filtrar</button></div>
    </form>

    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%">
            <thead><tr><th>Folio</th><th>Compromiso</th><th>Área y unidad</th><th>Fecha</th><th>Semáforo</th><th></th></tr></thead>
            <tbody>
                @forelse($commitments as $c)
                    <tr>
                        <td><a href="{{ route('commitments.show', $c) }}"><strong>{{ $c->code }}</strong></a></td>
                        <td>{{ $c->title }}<br><small class="text-muted">{{ $c->assignee ? 'Asignado a '.$c->assignee->name : $c->responsible }}@if($c->notes_count) · {{ $c->notes_count }} {{ $c->notes_count === 1 ? 'avance' : 'avances' }}@endif</small></td>
                        <td>{{ $c->department }}<br><small class="text-muted">{{ $c->unit }}</small></td>
                        <td>@if($c->due_on){{ $c->due_on->format('d/m/Y') }}@else<small class="text-muted">{{ Str::limit($c->due_text, 60) }}</small>@endif</td>
                        <td>@include('commitments.pill', ['status' => $c->status]) @if($c->isOverdue())<span class="pill pill-danger">Vencido</span>@endif</td>
                        <td>
                            <div class="table-actions">
                                <a href="{{ route('commitments.show', $c) }}">Abrir</a>
                                @if($c->status !== \App\Models\Commitment::DONE && $c->updatableBy($user))
                                    <form method="POST" action="{{ route('commitments.update', $c) }}" onsubmit="return confirm('¿Marcar {{ $c->code }} como completo?');">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="Verde">
                                        <button class="btn btn-secondary btn-sm" type="submit" style="padding:4px 8px; min-height:0;">Completar</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">Sin compromisos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $commitments->links() }}</div>
</div>
@endsection
