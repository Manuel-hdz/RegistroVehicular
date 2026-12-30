@extends('layouts.app')

@section('content')
<div class="card">
    <h2 style="margin:0;">Nuevo colaborador</h2>
    <p style="margin:4px 0 0; color:#6b7280;">Los campos con * son obligatorios.</p>
    <form method="POST" action="{{ route('personnel.store') }}" enctype="multipart/form-data">
        @csrf
        @if($candidate)
            <input type="hidden" name="job_candidate_id" value="{{ $candidate->id }}">
            <div class="alert alert-info" style="margin-top:14px;"><i class="bi bi-person-check"></i> Datos tomados del postulante. Revísalos y completa el número de empleado.</div>
        @endif
        @include('personnel.partials.form')
        <div class="pf-form-actions">
            <a class="btn btn-secondary" href="{{ route('personnel.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar colaborador</button>
        </div>
    </form>
</div>
@endsection
