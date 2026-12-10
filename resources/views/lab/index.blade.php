@extends('layouts.app')

@section('content')
@if($due->isNotEmpty())
<div class="card">
    <h3 class="section-title"><i class="bi bi-alarm"></i> Rupturas por hacer</h3>
    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%">
            <thead><tr><th>Toca</th><th>Muestra</th><th>Ubicación</th><th>Edad</th></tr></thead>
            <tbody>
                @foreach($due as $row)
                    <tr>
                        <td><span class="pill {{ $row['date']->isPast() && ! $row['date']->isToday() ? 'pill-danger' : ($row['date']->isToday() ? 'pill-warn' : 'pill-info') }}">{{ $row['date']->isToday() ? 'Hoy' : $row['date']->format('d/m/Y') }}</span></td>
                        <td><a href="{{ route('lab.show', $row['sample']) }}">{{ $row['sample']->folio }}</a></td>
                        <td>{{ $row['sample']->location }}</td>
                        <td>{{ $row['age'] }} días</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="card">
    <div class="page-head">
        <div>
            <h2>Pruebas de resistencia</h2>
            <p>Muestras de concreto y su resistencia a compresión a cada edad.</p>
        </div>
        @if($canEdit)<div class="page-actions"><a class="btn btn-primary" href="{{ route('lab.create') }}"><i class="bi bi-plus-lg"></i> Nueva muestra</a></div>@endif
    </div>

    <form method="GET" class="filter-bar">
        <div><label for="q">Buscar</label><input id="q" name="q" value="{{ request('q') }}" placeholder="Folio u obra"></div>
        <div>
            <label for="mezcla">Mezcla</label>
            <select id="mezcla" name="mezcla"><option value="">Todas</option>@foreach($mixes as $m)<option value="{{ $m }}" @selected(request('mezcla') === $m)>{{ $m }}</option>@endforeach</select>
        </div>
        <div class="filter-actions">
            <button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Filtrar</button>
            @if(request()->hasAny(['q', 'mezcla']))<a class="btn btn-link" href="{{ route('lab.index') }}">Limpiar</a>@endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle" style="width:100%">
            <thead><tr><th>Folio</th><th>Colado</th><th>Ubicación</th><th>Mezcla</th><th style="text-align:right;">f'c</th><th>Último resultado</th></tr></thead>
            <tbody>
                @forelse($samples as $s)
                    @php($last = $s->breaks->sortBy('age_days')->last())
                    <tr>
                        <td><a href="{{ route('lab.show', $s) }}">{{ $s->folio }}</a></td>
                        <td style="white-space:nowrap;">{{ $s->cast_on->format('d/m/Y') }}</td>
                        <td>{{ $s->location }}</td>
                        <td>{{ $s->mix ?? '—' }}</td>
                        <td style="text-align:right;">{{ number_format($s->design_strength, 0) }}</td>
                        <td>@if($last)<span class="pill {{ $last->age_days >= 28 ? ($last->percent($s) >= 100 ? 'pill-ok' : 'pill-danger') : 'pill-info' }}">{{ $last->age_days }} d · {{ number_format($last->percent($s), 0) }}%</span>@else <span class="pill pill-warn">Sin rupturas</span> @endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">Sin muestras.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $samples->links() }}</div>
</div>
@endsection
