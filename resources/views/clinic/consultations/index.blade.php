@extends('layouts.app')

@section('content')
@php($model = \App\Models\MedicalConsultation::class)
<div class="card">
    <div class="page-head">
        <div><h2>Consultas</h2><p>Atención diaria de la clínica. Lo médico se guarda cifrado.</p></div>
        @if($canEdit)<div class="page-actions"><a class="btn btn-primary" href="{{ route('clinic.consultations.create') }}"><i class="bi bi-plus-lg"></i> Nueva consulta</a></div>@endif
    </div>
    @include('clinic.partials.tabs')
    <form method="GET" class="filter-bar">
        <div><label for="buscar">Buscar</label><input id="buscar" name="buscar" value="{{ request('buscar') }}" placeholder="Folio, nombre o número"></div>
        <div><label for="tipo">Tipo</label><select id="tipo" name="tipo"><option value="">Todos</option>@foreach($model::KINDS as $key => $label)<option value="{{ $key }}" @selected(request('tipo') === $key)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="{{ request('desde') }}"></div>
        <div><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="{{ request('hasta') }}"></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Filtrar</button></div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle" style="width:100%">
            <thead><tr><th>Folio</th><th>Fecha</th><th>Paciente</th><th>Tipo</th><th>Resultado</th></tr></thead>
            <tbody>
                @forelse($consultations as $c)
                    <tr>
                        <td><a href="{{ route('clinic.consultations.show', $c) }}">{{ $c->folio }}</a></td>
                        <td>{{ $c->consulted_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $c->full_name }}<br><small class="text-muted">{{ $c->company }}</small></td>
                        <td><span class="pill {{ $c->kind === 'accidente' ? 'pill-danger' : 'pill-info' }}">{{ $model::KINDS[$c->kind] }}</span></td>
                        <td>{{ $model::DISPOSITIONS[$c->disposition] }}<br><small class="text-muted">{{ $c->attended_by }}</small></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-row">Sin consultas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $consultations->links() }}</div>
</div>
@endsection
