@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head"><div><h2>Fecha límite de la pre-nómina</h2><p>Se aplica a todas las semanas. Para cambiar solo una, usa la pantalla de esa semana.</p></div>
        <div class="page-actions"><a class="btn btn-sm btn-outline-secondary" href="{{ route('presheets.index') }}"><i class="bi bi-arrow-left"></i> Pre-nómina</a></div></div>
    @unless($rule)<div class="alert alert-info"><i class="bi bi-info-circle"></i> Aún no hay fecha límite: no se envían avisos hasta que la guardes.</div>@endunless
    <form method="POST" action="{{ route('presheets.rule') }}" class="filter-bar" style="margin:0;">@csrf @method('PUT')
        <div><label for="day">Enviar a más tardar el</label><select id="day" name="day" required>@foreach(\App\Support\PresheetDeadline::DAYS as $value => $label)<option value="{{ $value }}" @selected((int) old('day', $rule['day'] ?? 5) === $value)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="time">Hora</label><input id="time" type="time" name="time" value="{{ old('time', $rule['time'] ?? '12:00') }}" required></div>
        <div><label for="notice">Avisar desde</label><select id="notice" name="notice" required>@foreach([1 => '1 día antes', 2 => '2 días antes', 3 => '3 días antes'] as $value => $label)<option value="{{ $value }}" @selected((int) old('notice', $rule['notice'] ?? 1) === $value)>{{ $label }}</option>@endforeach</select></div>
        <div class="filter-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button></div>
    </form>
</div>

<div class="card">
    <div class="page-head"><div><h3 class="section-title" style="margin:0;">Quién captura</h3><p>Al designarlo recibe el permiso de capturar y solo ve esa unidad. El aviso sale en su pantalla; con correo, también le llega ahí.</p></div></div>
    <form method="POST" action="{{ route('presheets.designees.store') }}" class="filter-bar">@csrf
        <div><label for="hr_unit_id">Unidad</label><select id="hr_unit_id" name="hr_unit_id" required><option value="">Elige…</option>@foreach($units as $unit)<option value="{{ $unit->id }}" @selected((int) old('hr_unit_id') === $unit->id)>{{ $unit->name }}</option>@endforeach</select></div>
        <div class="filter-wide"><label for="user_id">Usuario</label><select id="user_id" name="user_id" required><option value="">Elige…</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected((int) old('user_id') === $user->id)>{{ $user->name }} ({{ $user->username }}{{ $user->department ? ' · '.$user->department : '' }})</option>@endforeach</select></div>
        <div class="filter-wide"><label for="email">Correo para avisos (opcional)</label><input id="email" type="email" name="email" maxlength="255" value="{{ old('email') }}"></div>
        <div class="filter-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-person-check"></i> Designar</button></div>
    </form>
    <div class="table-responsive"><table class="table align-middle" style="width:100%;">
        <thead><tr><th>Unidad</th><th>Usuario</th><th>Correo para avisos</th><th></th></tr></thead>
        <tbody>
            @forelse($units as $unit)
                @forelse($designees[$unit->id] ?? [] as $designee)
                    <tr>
                        <td><strong>{{ $unit->name }}</strong></td>
                        <td>{{ $designee->user->name }}@unless($designee->user->canPerform('prenomina', 'capturar')) <span class="pill pill-warn">Sin permiso o inactivo</span>@endunless</td>
                        <td>{{ $designee->email ?? 'Solo aviso en pantalla' }}</td>
                        <td><form method="POST" action="{{ route('presheets.designees.destroy', $designee) }}" style="margin:0;" onsubmit="return confirm('¿Quitar a este usuario de la unidad?');">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Quitar</button></form></td>
                    </tr>
                @empty
                    <tr><td><strong>{{ $unit->name }}</strong></td><td colspan="3"><span class="pill pill-warn">Nadie designado</span></td></tr>
                @endforelse
            @empty
                <tr><td colspan="4" class="empty-row">Aún no hay unidades. Se agregan en Reclutamiento › Unidades.</td></tr>
            @endforelse
        </tbody>
    </table></div>
    <p class="form-hint">Para cambiar un correo, designa otra vez al mismo usuario con el correo nuevo.</p>
</div>
@endsection
