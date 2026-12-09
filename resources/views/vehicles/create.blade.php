@extends('layouts.app')

@section('content')

<div class="card">
    <div class="page-head">
        <div>
            <h2>Nuevo vehículo</h2>
            <p>Solo la información disponible; todos los datos se pueden completar después.</p>
        </div>
    </div>
    <form method="POST" action="{{ route('vehicles.store') }}" enctype="multipart/form-data">
        @csrf
        @include('vehicles.partials.form-fields', [
            'vehicle' => null,
            'idPrefix' => 'create_vtype',
        ])
        <div class="form-actions actions-stick">
            <a class="btn btn-secondary" href="{{ route('vehicles.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection
