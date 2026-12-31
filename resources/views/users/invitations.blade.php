@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Solicitudes de registro</h2>
            <p>Personas que ya llenaron el formulario y esperan tu respuesta. Nadie entra hasta que aceptes su solicitud.</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('users.index') }}">Ver usuarios</a>
    </div>
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead><tr><th></th><th>Nombre</th><th>Usuario</th><th>Correo</th><th>Departamento</th><th>Centro de costos</th><th>Solicitó</th></tr></thead>
            <tbody>
                @forelse($requests as $item)
                    <tr>
                        <td><a class="btn btn-primary btn-sm" href="{{ route('user-invitations.show', $item) }}">Revisar</a></td>
                        <td>{{ $item->name }}</td>
                        <td>{{ $item->username }}</td>
                        <td>{{ $item->email }}</td>
                        <td>{{ $departments[$item->department] ?? $item->department }}</td>
                        <td>{{ $item->costCenter?->name ?? 'Sin asignar' }}</td>
                        <td>{{ $item->registered_at?->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">No hay solicitudes por revisar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="page-head">
        <div>
            <h2>Invitar por correo</h2>
            <p>Cada persona recibe un enlace propio para registrarse, válido {{ \App\Models\UserInvitation::VALID_DAYS }} días y para un solo registro.</p>
        </div>
        @if($unsent)
            <form method="POST" action="{{ route('user-invitations.send-pending') }}">@csrf
                <button class="btn btn-primary" type="submit"><i class="bi bi-send"></i> Enviar las pendientes ({{ $unsent }})</button>
            </form>
        @endif
    </div>
    <form method="POST" action="{{ route('user-invitations.store') }}">
        @csrf
        <label for="emails">Correos</label>
        <textarea id="emails" name="emails" rows="4" inputmode="email" autocomplete="off" spellcheck="false" maxlength="20000" required placeholder="uno@empresa.com&#10;otro@empresa.com">{{ old('emails') }}</textarea>
        @if($directoryEmails)
            <input type="text" data-directory-email data-add-email="emails" autocomplete="off" aria-label="Agregar correo del directorio" placeholder="Agregar del directorio: escribe un nombre o correo" style="margin-top:6px;">
        @endif
        <small class="form-hint">Uno por renglón o separados por coma. Puedes pegar una lista completa: se envían de 20 en 20 y el resto queda por enviar.</small>
        <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-send"></i> Enviar invitaciones</button></div>
    </form>
    @include('partials.directory-emails')
</div>

<div class="card">
    <h2>Invitaciones</h2>
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead><tr><th>Correo</th><th>Estado</th><th>Enviada</th><th>Vence</th><th>Usuario</th><th>Resolvió</th><th></th></tr></thead>
            <tbody>
                @forelse($invitations as $item)
                    @php([$label, $pill] = match (true) {
                        $item->status === 'aceptada' => ['Aceptada', 'pill-ok'],
                        $item->status === 'rechazada' => ['Denegada', 'pill-danger'],
                        ! $item->sent_at => ['Por enviar', 'pill-warn'],
                        ! $item->isOpen() => ['Vencida', 'pill-warn'],
                        default => ['Enviada, sin registrarse', 'pill-info'],
                    })
                    <tr>
                        <td>{{ $item->email }}</td>
                        <td><span class="pill {{ $pill }}">{{ $label }}</span></td>
                        <td>{{ $item->sent_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td>{{ $item->status === 'invitada' ? $item->expires_at?->format('d/m/Y') : '-' }}</td>
                        <td>{{ $item->username ?? '-' }}</td>
                        <td>{{ $item->resolved_at ? ($item->resolver?->name ?? 'Usuario eliminado').', '.$item->resolved_at->format('d/m/Y') : '-' }}</td>
                        <td>
                            @if($item->status === 'invitada')
                                <div class="table-actions">
                                    <form method="POST" action="{{ route('user-invitations.resend', $item) }}">@csrf<button class="btn btn-secondary btn-sm" type="submit">{{ $item->sent_at ? 'Reenviar' : 'Enviar' }}</button></form>
                                    <form method="POST" action="{{ route('user-invitations.destroy', $item) }}" onsubmit="return confirm('¿Cancelar esta invitación? Su enlace dejará de servir.')">@csrf @method('DELETE')<button class="btn btn-secondary btn-sm" type="submit">Cancelar</button></form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">Todavía no se han enviado invitaciones.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $invitations->links() }}</div>
</div>
@endsection
