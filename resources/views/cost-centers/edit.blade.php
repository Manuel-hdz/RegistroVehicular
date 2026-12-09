@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <h2>Editar centro de costos</h2>
    </div>
    <form method="POST" action="{{ route('cost-centers.update', $costCenter) }}">
        @csrf
        @method('PUT')
        @include('cost-centers.partials.form', ['costCenter' => $costCenter])
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ route('cost-centers.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Actualizar</button>
        </div>
    </form>
</div>
@endsection
