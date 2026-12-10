@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Avance de obra</h2>
            <p>Metros avanzados por obra del {{ $from->format('d/m/Y') }} al {{ $to->format('d/m/Y') }}.</p>
        </div>
        @if($canEdit)<div class="page-actions"><a class="btn btn-primary" href="{{ route('mine.create') }}"><i class="bi bi-plus-lg"></i> Registrar avance</a></div>@endif
    </div>

    <form method="GET" class="filter-bar">
        <div><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="{{ $from->toDateString() }}"></div>
        <div><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="{{ $to->toDateString() }}"></div>
        <div><label for="obra">Obra</label><input id="obra" name="obra" value="{{ request('obra') }}"></div>
        <div class="filter-actions">
            <button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Filtrar</button>
            @if(request()->hasAny(['desde', 'hasta', 'obra']))<a class="btn btn-link" href="{{ route('mine.index') }}">Limpiar</a>@endif
        </div>
    </form>

    <div class="stat-grid" style="margin-bottom:16px;">
        <div class="stat-tile"><small>Avance total</small><strong>{{ number_format($byWork->sum('meters'), 1) }} m</strong></div>
        <div class="stat-tile"><small>Obras</small><strong>{{ $byWork->count() }}</strong></div>
        <div class="stat-tile"><small>Disparos</small><strong>{{ number_format($byWork->sum('shots')) }}</strong></div>
        @foreach($explosives as $e)
            <div class="stat-tile"><small>{{ $e->product }}</small><strong>{{ number_format((float) $e->total, $e->unit === 'KG' || $e->unit === 'METRO' ? 1 : 0) }} {{ mb_strtolower($e->unit ?? '') }}</strong></div>
        @endforeach
    </div>

    @if($byWork->isNotEmpty())
        <h3 class="section-title"><i class="bi bi-signpost-split"></i> Por obra</h3>
        <div class="table-responsive" style="margin-bottom:16px;">
            <table class="table table-sm align-middle" style="width:100%">
                <thead><tr><th>Obra</th><th style="text-align:right;">Registros</th><th style="text-align:right;">Disparos</th><th style="text-align:right;">Metros</th></tr></thead>
                <tbody>
                    @foreach($byWork as $w)
                        <tr><td><a href="{{ route('mine.index', ['desde' => $from->toDateString(), 'hasta' => $to->toDateString(), 'obra' => $w->work]) }}">{{ $w->work }}</a></td>
                            <td style="text-align:right;">{{ $w->entries }}</td><td style="text-align:right;">{{ (int) $w->shots }}</td><td style="text-align:right;"><strong>{{ number_format((float) $w->meters, 1) }}</strong></td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h3 class="section-title"><i class="bi bi-list-ul"></i> Registros</h3>
    <div class="table-responsive">
        <table class="table align-middle" style="width:100%">
            <thead><tr><th>Folio</th><th>Fecha</th><th>Turno</th><th>Obra</th><th style="text-align:right;">Machote</th><th style="text-align:right;">Avance (m)</th><th style="text-align:right;">Disparos</th><th style="text-align:right;">Barrenos</th><th></th></tr></thead>
            <tbody>
                @forelse($advances as $a)
                    <tr>
                        <td>{{ $a->folio }}</td>
                        <td style="white-space:nowrap;">{{ $a->advanced_on->format('d/m/Y') }}</td>
                        <td>{{ $a->shift ? (\App\Models\Repair::SHIFTS[$a->shift] ?? $a->shift) : '—' }}</td>
                        <td>{{ $a->work }}<br><small class="text-muted">{{ collect([$a->client, $a->area, $a->block])->filter()->unique()->implode(' · ') }}</small></td>
                        <td style="text-align:right;">{{ $a->section !== null ? number_format($a->section, 1) : '—' }}</td>
                        <td style="text-align:right;"><strong>{{ number_format($a->advance, 1) }}</strong></td>
                        <td style="text-align:right;">{{ $a->shots ?? '—' }}</td>
                        <td style="text-align:right;">{{ $a->holes_drilled ?? '—' }}</td>
                        <td class="table-actions">@if($canEdit)<a href="{{ route('mine.edit', $a) }}" title="Editar" aria-label="Editar"><i class="bi bi-pencil"></i></a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-row">Sin avance registrado en este periodo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $advances->links() }}</div>
</div>
@endsection
