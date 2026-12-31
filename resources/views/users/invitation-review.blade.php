@extends('layouts.app')

@section('content')
@php($selectedCenters = array_map('intval', old('cost_center_ids', array_filter([$invitation->cost_center_id]))))
<div class="card">
    <div class="page-head">
        <div>
            <h2>Solicitud de {{ $invitation->name }}</h2>
            <p>{{ $invitation->email }} · Solicitó el {{ $invitation->registered_at?->format('d/m/Y H:i') }} · Se le avisará por correo lo que decidas.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('user-invitations.index') }}">Volver</a>
    </div>
    <form method="POST" action="{{ route('user-invitations.accept', $invitation) }}" id="acceptForm">
        @csrf
        <section class="form-section">
            <h3><i class="bi bi-person-badge"></i> Cuenta</h3>
            <div class="form-grid">
                <div>
                    <label for="name">Nombre</label>
                    <input id="name" name="name" value="{{ old('name', $invitation->name) }}" maxlength="150" required>
                </div>
                <div>
                    <label for="username">Usuario</label>
                    <input id="username" name="username" value="{{ old('username', $invitation->username) }}" maxlength="191" required>
                </div>
                <div>
                    <label for="role">Tipo de usuario</label>
                    <select id="role" name="role" required>
                        @foreach($roles as $key => $label)<option value="{{ $key }}" @selected(old('role', 'user') === $key)>{{ $label }}</option>@endforeach
                    </select>
                    <small class="form-hint">El administrador controla por completo el módulo de su departamento; el auxiliar, solo las acciones que marques.</small>
                </div>
                <div>
                    <label for="department">Departamento</label>
                    <select id="department" name="department" required>
                        @foreach($departments as $key => $label)<option value="{{ $key }}" @selected(old('department', $invitation->department) === $key)>{{ $label }}</option>@endforeach
                    </select>
                    <small class="form-hint">Lo eligió la persona: confírmalo, porque define a qué módulos entra.</small>
                </div>
            </div>
        </section>
        <section class="form-section">
            <h3><i class="bi bi-buildings"></i> Centros de costos</h3>
            <div class="check-grid">
                @foreach($costCenters as $center)
                    <label class="check-card"><input type="checkbox" name="cost_center_ids[]" value="{{ $center->id }}" @checked(in_array($center->id, $selectedCenters, true))><span>{{ $center->name }}</span></label>
                @endforeach
            </div>
        </section>
        <section class="form-section">
            <h3><i class="bi bi-shield-check"></i> Permisos</h3>
            <label style="margin-bottom:12px;">Acciones por módulo (auxiliares o acceso parcial)</label>
            @include('users.partials.module-actions', ['modules' => $moduleCatalog, 'selected' => old('module_actions', [])])
            <label style="margin:18px 0 12px;">Acceso especial completo a otros módulos</label>
            <div class="check-grid">
                @foreach($moduleOptions as $key => $label)
                    <label class="check-card"><input type="checkbox" name="module_permissions[]" value="{{ $key }}" @checked(in_array($key, old('module_permissions', []), true))><span>{{ $label }}</span></label>
                @endforeach
            </div>
        </section>
        <div class="form-actions actions-stick">
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Aceptar y crear usuario</button>
        </div>
    </form>
</div>

<div class="card">
    <h2>Denegar la solicitud</h2>
    <form method="POST" action="{{ route('user-invitations.reject', $invitation) }}" onsubmit="return confirm('¿Denegar esta solicitud? No se creará la cuenta.')">
        @csrf
        <label for="rejection_reason">Motivo (opcional, se incluye en el correo)</label>
        <textarea id="rejection_reason" name="rejection_reason" rows="2" maxlength="500">{{ old('rejection_reason') }}</textarea>
        <div class="form-actions"><button class="btn btn-danger" type="submit">Denegar</button></div>
    </form>
</div>
@endsection
