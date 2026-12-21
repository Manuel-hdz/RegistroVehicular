@extends('layouts.app')

@section('content')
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
