@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <h2>Editar refacción</h2>
    </div>
    <form method="POST" action="{{ route('parts.update', $part) }}">
        @csrf
        @method('PUT')
        @include('parts.partials.form', ['part' => $part])
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ route('parts.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Actualizar</button>
        </div>
    </form>
</div>
@endsection
