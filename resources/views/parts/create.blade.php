@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <h2>Nueva refacción</h2>
    </div>
    <form method="POST" action="{{ route('parts.store') }}">
        @csrf
        @include('parts.partials.form', ['part' => null])
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ route('parts.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection
