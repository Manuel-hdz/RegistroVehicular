@extends('layouts.app')

@section('content')
<div class="card" style="max-width:520px; margin:24px auto; padding:28px;">
    <div style="display:flex; align-items:center; gap:12px; margin-bottom:18px;">
        <img src="@publicAsset('images/logo_marca_oscuro.png')" alt="MARCA Shotcrete" style="height:52px; width:auto;">
        <span><strong style="display:block;">Sistema de Administración Integral</strong><small>Concreto Lanzado de Fresnillo MARCA</small></span>
    </div>
    @if($invitation?->isOpen())
        <h2 style="font-size:1.25rem; margin:0 0 6px;">Registro de usuario</h2>
        <p class="text-soft" style="margin:0 0 16px;">Invitación para {{ $invitation->email }}. Sistemas revisará tu solicitud y te avisará a ese correo.</p>
        <form method="POST" action="{{ route('registration.store', $invitation->token) }}" class="grid" id="registrationForm">
            @csrf
            <div>
                <label for="name">Nombre completo</label>
                <input id="name" name="name" value="{{ old('name') }}" maxlength="150" autocomplete="name" autofocus required>
            </div>
            <div>
                <label for="username">Usuario</label>
                <input id="username" name="username" value="{{ old('username') }}" minlength="3" maxlength="60" autocomplete="username" autocapitalize="none" spellcheck="false" required>
                <small class="form-hint">Con él entrarás al sistema. Sin espacios ni acentos; por ejemplo, juan.perez</small>
            </div>
            <div>
                <label for="cost_center_id">Centro de costos</label>
                <select id="cost_center_id" name="cost_center_id" required>
                    <option value="">Elige uno</option>
                    @foreach($costCenters as $center)<option value="{{ $center->id }}" @selected((int) old('cost_center_id') === $center->id)>{{ $center->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="department">Departamento</label>
                <select id="department" name="department" required>
                    <option value="">Elige uno</option>
                    @foreach($departments as $key => $label)<option value="{{ $key }}" @selected(old('department') === $key)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                <small class="form-hint">Mínimo 8 caracteres, con letras y números.</small>
                <label class="check-inline" style="min-height:auto; margin-top:6px;"><input type="checkbox" onchange="document.getElementById('password').type = this.checked ? 'text' : 'password'"> Mostrar contraseña</label>
            </div>
            <button class="btn btn-primary" type="submit" style="width:100%; min-height:42px;">Enviar solicitud</button>
        </form>
    @elseif($invitation?->status === \App\Models\UserInvitation::PENDING)
        <h2 style="font-size:1.25rem; margin:0 0 6px;">Solicitud enviada</h2>
        <p>Recibimos tu solicitud con el usuario <strong>{{ $invitation->username }}</strong>. Todavía no puedes entrar: cuando Sistemas la revise te llegará un correo a {{ $invitation->email }}.</p>
    @elseif($invitation?->status === \App\Models\UserInvitation::ACCEPTED)
        <h2 style="font-size:1.25rem; margin:0 0 6px;">Tu cuenta ya está lista</h2>
        <p>Entra con tu usuario y la contraseña que elegiste.</p>
        <a class="btn btn-primary" href="{{ route('login') }}">Iniciar sesión</a>
    @elseif($invitation?->status === \App\Models\UserInvitation::REJECTED)
        <h2 style="font-size:1.25rem; margin:0 0 6px;">Solicitud no aceptada</h2>
        <p>Si crees que es un error, comunícate con el área de Sistemas.</p>
    @else
        <h2 style="font-size:1.25rem; margin:0 0 6px;">Este enlace ya no sirve</h2>
        <p>La invitación venció, se canceló o se reemplazó por una más reciente. Revisa si tienes otro correo de invitación o pide una nueva al área de Sistemas.</p>
    @endif
</div>
@endsection
