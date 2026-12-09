@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Editar mecánico</h2>
            <p>{{ $mechanic->personnel?->full_name ?? $mechanic->name }}</p>
        </div>
    </div>
    <form method="POST" action="{{ route('mechanics.update', $mechanic) }}">
        @csrf
        @method('PUT')
        @include('mechanics.partials.form', ['mechanic' => $mechanic])
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ route('mechanics.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection

@include('partials.searchable-select-scripts')
