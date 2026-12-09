@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Nuevo mecánico</h2>
            <p>Enlaza a una persona de RRHH y captura su salario diario.</p>
        </div>
    </div>
    <form method="POST" action="{{ route('mechanics.store') }}">
        @csrf
        @include('mechanics.partials.form', ['mechanic' => null])
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ route('mechanics.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection

@include('partials.searchable-select-scripts')
