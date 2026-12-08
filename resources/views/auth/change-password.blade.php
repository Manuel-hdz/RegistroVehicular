@extends('layouts.app')

@section('content')
<div class="card" style="max-width:520px; margin:40px auto;">
    <h2 style="margin-top:0">Cambiar contrase&ntilde;a</h2>
    @if($forced)
        <p class="alert alert-warning">
            Tu contrase&ntilde;a es temporal. Para continuar debes crear una nueva contrase&ntilde;a personal.
        </p>
    @endif
    <form method="POST" action="{{ route('password.change.update') }}" class="grid">
        @csrf
        @method('PUT')
        <div>
            <label>Contrase&ntilde;a actual</label>
            <input type="password" name="current_password" required autocomplete="current-password">
            @error('current_password')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div>
            <label>Nueva contrase&ntilde;a</label>
            <input type="password" name="password" required autocomplete="new-password">
            <div class="small text-muted">M&iacute;nimo 8 caracteres, con letras y n&uacute;meros.</div>
            @error('password')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div>
            <label>Confirmar nueva contrase&ntilde;a</label>
            <input type="password" name="password_confirmation" required autocomplete="new-password">
        </div>
        <div class="row" style="gap:8px">
            <button class="btn btn-primary" type="submit">Guardar contrase&ntilde;a</button>
        </div>
    </form>
    <form method="POST" action="{{ route('logout') }}" style="margin-top:12px">
        @csrf
        <button class="btn btn-secondary" type="submit">Cerrar sesi&oacute;n</button>
    </form>
</div>
@endsection
