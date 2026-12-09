@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Editar conductor</h2>
            <p>{{ $driver->personnel?->full_name ?? $driver->name }}</p>
        </div>
    </div>
    <form method="POST" action="{{ route('drivers.update', $driver) }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="page" value="{{ request('page') }}">
        @include('drivers.partials.form', ['driver' => $driver])
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ route('drivers.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Actualizar</button>
        </div>
    </form>
</div>
@endsection

@include('partials.searchable-select-scripts')
