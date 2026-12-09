@extends('layouts.app')

@section('content')
<div class="card">
    <h2 style="margin:0;">Nuevo colaborador</h2>
    <p style="margin:4px 0 0; color:#6b7280;">Los campos con * son obligatorios.</p>
    <form method="POST" action="{{ route('personnel.store') }}" enctype="multipart/form-data">
        @csrf
        @include('personnel.partials.form', ['personnel' => null])
        <div class="pf-form-actions">
            <a class="btn btn-secondary" href="{{ route('personnel.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar colaborador</button>
        </div>
    </form>
</div>
@endsection
