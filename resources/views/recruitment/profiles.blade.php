@extends('layouts.app')

@section('content')
@include('recruitment.tabs')
<div class="card">
    <div class="page-head"><div><h2>Perfiles de puesto</h2><p>Lo que la mina pide para cada puesto. Se eligen al crear una vacante.</p></div></div>
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%;">
            <thead><tr><th>Puesto</th><th>Escolaridad</th><th>Experiencia</th><th>Requisitos</th><th>Funciones</th>@if($canEdit)<th></th>@endif</tr></thead>
            <tbody>
                @forelse($profiles as $profile)
                    <tr>
                        <td><strong>{{ $profile->name }}</strong>@unless($profile->active) <span class="pill">Inactivo</span>@endunless<div class="text-soft" style="font-size:13px;">{{ $profile->area }}</div></td>
                        <td>{{ $profile->education_level ?: '—' }}</td>
                        <td>{{ $profile->experience ?: '—' }}</td>
                        <td style="white-space:pre-line;">{{ $profile->requirements ?: '—' }}</td>
                        <td style="white-space:pre-line;">{{ $profile->functions ?: '—' }}</td>
                        @if($canEdit)<td><a class="btn btn-sm btn-outline-primary" href="{{ route('recruitment.profiles.index', ['editar' => $profile->id]) }}#perfil" aria-label="Editar {{ $profile->name }}"><i class="bi bi-pencil-square"></i></a></td>@endif
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">Aún no hay perfiles de puesto.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@if($canEdit)
    @php($value = fn (string $field) => old($field, $editing->{$field}))
    <div class="card" id="perfil">
        <h3 class="section-title"><i class="bi bi-person-badge"></i> {{ $editing->exists ? 'Editar '.$editing->name : 'Nuevo perfil' }}</h3>
        <form method="POST" action="{{ $editing->exists ? route('recruitment.profiles.update', $editing) : route('recruitment.profiles.store') }}">
            @csrf
            @if($editing->exists) @method('PUT') @endif
            <div class="form-grid">
                <div><label for="name">Puesto *</label><input id="name" name="name" value="{{ $value('name') }}" maxlength="120" required></div>
                <div><label for="area">Área</label><input id="area" name="area" value="{{ $value('area') }}" maxlength="120"></div>
                <div><label for="education_level">Escolaridad mínima</label><select id="education_level" name="education_level"><option value="">Sin indicar</option>@foreach(\App\Models\Personnel::EDUCATION_LEVELS as $level)<option @selected($value('education_level') === $level)>{{ $level }}</option>@endforeach</select></div>
                <div class="wide"><label for="experience">Experiencia</label><input id="experience" name="experience" value="{{ $value('experience') }}" maxlength="255"></div>
                <div class="wide"><label for="requirements">Requisitos de la mina</label><textarea id="requirements" name="requirements" rows="4" maxlength="5000">{{ $value('requirements') }}</textarea></div>
                <div class="wide"><label for="functions">Funciones</label><textarea id="functions" name="functions" rows="4" maxlength="5000">{{ $value('functions') }}</textarea></div>
                <div class="wide"><label class="check-inline"><input type="checkbox" name="active" value="1" @checked($errors->any() ? old('active') : $editing->active)> Activo</label></div>
            </div>
            <div class="form-actions">
                @if($editing->exists)<a class="btn btn-secondary" href="{{ route('recruitment.profiles.index') }}">Cancelar</a>@endif
                <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar perfil</button>
            </div>
        </form>
    </div>
@endif
@endsection
