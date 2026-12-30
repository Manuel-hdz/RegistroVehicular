@extends('layouts.app')

@section('content')
@include('recruitment.tabs')
<div class="card">
    <div class="page-head">
        <div><h2>Postulantes</h2><p>Seguimiento: la fecha de cada etapa y cómo va. Pulsa el nombre para capturar.</p></div>
        @if($canEdit)<a class="btn btn-primary" href="{{ route('recruitment.candidates.create', array_filter(['vacante' => request('vacante')])) }}"><i class="bi bi-person-plus"></i> Nuevo postulante</a>@endif
    </div>
    <form method="GET" class="filter-bar">
        @if(request('vacante'))<input type="hidden" name="vacante" value="{{ request()->integer('vacante') }}">@endif
        <div class="filter-wide"><label for="fSearch">Nombre</label><input id="fSearch" name="buscar" value="{{ $search }}" placeholder="Nombre o apellidos, en cualquier orden"></div>
        @include('recruitment.unit-filter')
        <div><label for="fPosition">Puesto</label>
            <select id="fPosition" name="puesto"><option value="">Todos</option>@foreach($positions as $option)<option @selected($position === $option)>{{ $option }}</option>@endforeach</select>
        </div>
        <div><label for="fStatus">Estado</label>
            <select id="fStatus" name="estado">@foreach(\App\Models\JobCandidate::STATUSES + ['todos' => 'Todos'] as $key => $label)<option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>@endforeach</select>
        </div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit">Buscar</button>@if(request('vacante'))<a class="btn btn-outline-secondary" href="{{ route('recruitment.candidates.index') }}">Quitar vacante</a>@endif</div>
    </form>
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%;">
            <thead><tr><th>Postulante</th><th>Unidad y puesto</th>@foreach(\App\Models\JobCandidate::STAGES as $label)<th>{{ $label }}</th>@endforeach<th>Estado</th></tr></thead>
            <tbody>
                @forelse($candidates as $candidate)
                    <tr>
                        <td><a href="{{ route('recruitment.candidates.show', $candidate) }}"><strong>{{ $candidate->full_name }}</strong></a></td>
                        <td>{{ $candidate->unit->name }}<div class="text-soft" style="font-size:13px;">{{ $candidate->position }}</div></td>
                        @foreach(array_keys(\App\Models\JobCandidate::STAGES) as $stage)<td>@include('recruitment.stage', ['info' => $candidate->stageInfo($stage)])</td>@endforeach
                        <td><span class="pill {{ ['en_proceso' => 'pill-info', 'contratado' => 'pill-ok', 'rechazado' => 'pill-danger'][$candidate->status] ?? '' }}">{{ $candidate::STATUSES[$candidate->status] }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-row">No hay postulantes con ese filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $candidates->links() }}</div>
</div>
@endsection
