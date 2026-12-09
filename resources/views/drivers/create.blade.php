@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Nuevo conductor</h2>
            <p>Enlaza a una persona de RRHH y registra su licencia.</p>
        </div>
    </div>
    <form method="POST" action="{{ route('drivers.store') }}">
        @csrf
        @include('drivers.partials.form', ['driver' => null])
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ route('drivers.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection

@include('partials.searchable-select-scripts')
