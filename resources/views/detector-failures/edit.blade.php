@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head"><div><h2>Falla del detector {{ $failure->serial }}</h2></div></div>
    <form method="POST" action="{{ route('detector-failures.update', $failure) }}">
        @csrf @method('PUT')
        @include('detector-failures.form')
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ route('detector-failures.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection
