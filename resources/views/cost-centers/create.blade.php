@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <h2>Nuevo centro de costos</h2>
    </div>
    <form method="POST" action="{{ route('cost-centers.store') }}">
        @csrf
        @include('cost-centers.partials.form', ['costCenter' => null])
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ route('cost-centers.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection
