@extends('layouts.app')

@section('content')
<div class="card" style="margin-bottom:16px;">
    <div class="page-head"><div><h2>Medicamentos</h2><p>Existencia de la clínica. Al surtir una consulta sale primero lo que caduca antes; lo caducado no se surte.</p></div></div>
    @include('clinic.partials.tabs')
    <div class="stat-grid" style="margin-bottom:16px;">
        @foreach($tiles as $key => [$label, $value])<a class="stat-tile {{ $value ? 'warn' : '' }}" href="{{ route('clinic.medicines.index', ['ver' => $key]) }}"><small>{{ $label }}</small><strong>{{ $value }}</strong></a>@endforeach
    </div>
    <form method="GET" class="filter-bar">
        <div><label for="buscar">Buscar</label><input id="buscar" name="buscar" value="{{ request('buscar') }}"></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Filtrar</button>@if(request()->hasAny(['buscar', 'ver']))<a class="btn btn-link" href="{{ route('clinic.medicines.index') }}">Ver todos</a>@endif</div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle" style="width:100%">
            <thead><tr><th>Nombre</th><th style="text-align:right;">Existencia</th><th style="text-align:right;">Mínimo</th><th>Próxima caducidad</th></tr></thead>
            <tbody>
                @forelse($medicines as $m)
                    <tr>
                        <td><a href="{{ route('clinic.medicines.show', $m) }}">{{ $m->name }}</a> @unless($m->active)<span class="pill pill-info">Inactivo</span>@endunless<br><small class="text-muted">{{ \App\Models\Medicine::KINDS[$m->kind] }}</small></td>
                        <td style="text-align:right;">{{ (int) $m->stock }} {{ $m->unit }} @if($low->contains($m->id))<br><span class="pill pill-warn">Resurtir</span>@endif</td>
                        <td style="text-align:right;">{{ $m->min_stock }}</td>
                        <td>{{ $m->next_expiry ? \Illuminate\Support\Carbon::parse($m->next_expiry)->format('d/m/Y') : '—' }} @if($m->expired)<br><span class="pill pill-danger">{{ $m->expired }} caducados</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-row">Sin medicamentos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $medicines->links() }}</div>
</div>
@if($canEdit)
    <div class="card">
        <h3 class="section-title"><i class="bi bi-plus-lg"></i> Nuevo medicamento o material</h3>
        <form method="POST" action="{{ route('clinic.medicines.store') }}">
            @csrf
            <div class="form-grid">@include('clinic.medicines.fields', ['medicine' => null])</div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Guardar</button></div>
        </form>
    </div>
@endif
@endsection
