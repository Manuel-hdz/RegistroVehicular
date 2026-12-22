@extends('layouts.app')

@section('content')
@if($service->requester_id)
<div class="card" style="margin-bottom:16px;">
    <h3 class="section-title"><i class="bi bi-life-preserver"></i> Ticket de {{ $service->requester?->name }}</h3>
    @include('tickets.details', ['ticket' => $service])
    <p style="margin:8px 0 0;"><small class="text-muted">El solicitante ve el estado y los avances que registres. No ve los campos «Reparación o acción» ni «Evidencia o bloqueo».</small></p>
</div>
@endif
@include('systems-progress.panel', ['title' => $service->folio.': '.$service->request, 'report' => $service, 'action' => route('it-services.progress', $service), 'startedOn' => $service->reported_on])
<div class="card">
    <div class="page-head"><div><h2>Editar servicio {{ $service->folio }}</h2></div></div>
    <form method="POST" action="{{ route('it-services.update', $service) }}">
        @csrf @method('PUT')
        @include('it-services.form')
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ route('it-services.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection
