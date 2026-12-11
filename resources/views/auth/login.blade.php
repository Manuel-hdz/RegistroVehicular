@extends('layouts.app')

@push('head')
<style>
    .login-shell { min-height: calc(100vh - 140px); display: flex; align-items: center; justify-content: center; }
    .login-card { width: 100%; max-width: 400px; padding: 28px; }
    .login-brand { display: flex; align-items: center; gap: 12px; margin-bottom: 22px; }
    .login-brand .mark { width: 44px; height: 44px; border-radius: 12px; background: var(--green); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.35rem; }
    .login-brand strong { display: block; font-size: 1.05rem; line-height: 1.2; }
    .login-brand small { display: block; }
    .login-card .btn-primary { width: 100%; min-height: 42px; }
</style>
@endpush

@section('content')
<div class="login-shell">
    <div class="card login-card">
        <div class="login-brand">
            <img src="@publicAsset('images/logo_marca_oscuro.png')" alt="MARCA Shotcrete" style="height:56px; width:auto;">
            <span>
                <strong>Sistema de Administración Integral</strong>
                <small>Concreto Lanzado de Fresnillo MARCA</small>
            </span>
        </div>
        <h2 style="font-size:1.15rem; margin:0 0 14px;">Iniciar sesión</h2>
        <form method="POST" action="{{ route('login.post') }}" class="grid">
            @csrf
            <div>
                <label for="username">Usuario</label>
                <input type="text" id="username" name="username" value="{{ old('username') }}" autocomplete="username" autofocus required>
            </div>
            <div>
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </div>
            <label class="check-inline" style="min-height:auto;">
                <input type="checkbox" name="remember" value="1"> Recordarme en este equipo
            </label>
            <button class="btn btn-primary" type="submit">Entrar</button>
        </form>
    </div>
</div>
@endsection
