@extends('layouts.app')

@section('content')
@include('systems-progress.panel', ['title' => 'detector '.$failure->serial.': '.$failure->failure, 'report' => $failure, 'action' => route('detector-failures.progress', $failure), 'startedOn' => $failure->failed_on])
<div class="card">
    <div class="page-head"><div><h2>Editar falla del detector {{ $failure->serial }}</h2></div></div>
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
