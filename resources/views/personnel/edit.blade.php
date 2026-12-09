@extends('layouts.app')

@section('content')
<div class="card">
    <h2 style="margin:0;">Editar colaborador</h2>
    <p style="margin:4px 0 0; color:#6b7280;">{{ $personnel->employee_number }} · {{ $personnel->full_name }}</p>
    <form method="POST" action="{{ route('personnel.update', $personnel) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="page" value="{{ request('page') }}">
        @include('personnel.partials.form', ['personnel' => $personnel])
        <div class="pf-form-actions">
            <a class="btn btn-secondary" href="{{ route('personnel.index', ['personnel_id' => $personnel->id, 'estado' => 'todos']) }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar cambios</button>
        </div>
    </form>
</div>
@endsection
