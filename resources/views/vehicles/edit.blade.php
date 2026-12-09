@extends('layouts.app')

@section('content')

<div class="card">
    <div class="page-head">
        <div>
            <h2>Editar vehículo</h2>
            <p>{{ $vehicle->unit_name ?: ($vehicle->identifier ?: $vehicle->plate) }}</p>
        </div>
    </div>
    <form method="POST" action="{{ route('vehicles.update', $vehicle) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="page" value="{{ request('page') }}">
        @include('vehicles.partials.form-fields', [
            'vehicle' => $vehicle,
            'idPrefix' => 'edit_vtype',
        ])
        <div class="form-actions actions-stick">
            <a class="btn btn-secondary" href="{{ route('vehicles.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Actualizar</button>
        </div>
    </form>
</div>
@endsection
