@extends('layouts.app')

@section('content')
<div class="card">
    <h2 style="margin:0 0 6px;">Chat interno</h2>
    <p style="margin:0; color:#6b7280;">Mensajes entre usuarios del sistema, directos o por grupo, con fotos y PDF. Solo el superadministrador lo enciende o apaga; los mensajes no se borran al apagarlo.</p>
    <form method="POST" action="{{ route('chat-settings.toggle') }}" style="display:flex; gap:12px; align-items:center; margin-top:12px; flex-wrap:wrap;">
        @csrf @method('PUT')
        <span class="pill {{ $enabled ? 'pill-ok' : 'pill-warn' }}">{{ $enabled ? 'Encendido' : 'Apagado' }}</span>
        <input type="hidden" name="enabled" value="{{ $enabled ? 0 : 1 }}">
        <button class="btn {{ $enabled ? 'btn-outline-danger' : 'btn-primary' }}" type="submit">{{ $enabled ? 'Apagar el chat para todos' : 'Encender el chat' }}</button>
        @if($disabledCount)<small style="color:#6b7280;">{{ $disabledCount }} personas activas tienen el chat deshabilitado.</small>@endif
    </form>
</div>

<div class="card" style="margin-top:12px;">
    <h3 style="margin-top:0;">Quién puede usarlo</h3>
    <form method="GET" action="{{ route('chat-settings.index') }}" style="display:flex; gap:8px; margin-bottom:10px;">
        <input name="buscar" value="{{ $search }}" placeholder="Nombre, usuario o departamento">
        <button class="btn btn-secondary" type="submit">Buscar</button>
    </form>
    <form method="POST" action="{{ route('chat-settings.users') }}">
        @csrf @method('PATCH')
        <div style="display:flex; gap:8px; margin-bottom:8px;">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="this.form.querySelectorAll('.chat-user').forEach((box) => box.checked = true)">Marcar todos</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="this.form.querySelectorAll('.chat-user').forEach((box) => box.checked = false)">Desmarcar todos</button>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-striped align-middle" style="width:100%;">
                <thead><tr><th style="width:80px;">Chat</th><th>Nombre</th><th>Usuario</th><th>Departamento</th></tr></thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>
                                <input type="hidden" name="shown[]" value="{{ $user->id }}">
                                <input type="checkbox" class="chat-user" name="enabled[]" value="{{ $user->id }}" @checked($user->chat_enabled) aria-label="Chat para {{ $user->name }}">
                            </td>
                            <td>{{ $user->name }}</td>
                            <td><code>{{ $user->username }}</code></td>
                            <td>{{ $user->department }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="text-align:center; color:#6b7280;">Sin personas con esa búsqueda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->isNotEmpty())<button class="btn btn-primary" type="submit">Guardar</button>@endif
    </form>
</div>
@endsection
