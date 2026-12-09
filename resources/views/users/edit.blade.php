@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Editar usuario</h2>
            <p>{{ $user->name }} · Solo SuperAdmin</p>
        </div>
    </div>
    <form method="POST" action="{{ route('users.update', $user) }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="page" value="{{ request('page') }}">
        @include('users.partials.form', ['user' => $user])
        <div class="form-actions actions-stick">
            <a class="btn btn-secondary" href="{{ route('users.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar cambios</button>
        </div>
    </form>
</div>
@endsection
