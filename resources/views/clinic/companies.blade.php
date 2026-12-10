@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Empresas externas</h2>
            <p>Empresas a las que la clínica da servicio. Aparecen como sugerencia en el campo Empresa del historial.</p>
        </div>
    </div>
    @include('clinic.partials.tabs')

    @if($canEdit)
        <form method="POST" action="{{ $editing->exists ? route('clinic.companies.update', $editing) : route('clinic.companies.store') }}" class="panel-soft" style="margin-bottom:16px;">
            @csrf
            @if($editing->exists) @method('PUT') @endif
            <h3 class="section-title"><i class="bi bi-building-add"></i> {{ $editing->exists ? 'Editar '.$editing->name : 'Registrar empresa' }}</h3>
            <div class="form-grid">
                <div><label for="name">Nombre *</label><input id="name" name="name" value="{{ old('name', $editing->name) }}" maxlength="120" required></div>
                <div><label for="legal_name">Razón social o RFC</label><input id="legal_name" name="legal_name" value="{{ old('legal_name', $editing->legal_name) }}" maxlength="160"></div>
                <div><label for="business_type">Giro</label><input id="business_type" name="business_type" value="{{ old('business_type', $editing->business_type) }}" maxlength="60"></div>
                <div><label for="phone">Teléfono</label><input id="phone" name="phone" value="{{ old('phone', $editing->phone) }}" maxlength="40"></div>
                <div style="grid-column:1 / -1;"><label for="address">Domicilio</label><input id="address" name="address" value="{{ old('address', $editing->address) }}" maxlength="255"></div>
                <label class="check-inline"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked(old('active', $editing->active))> Activa</label>
            </div>
            <div class="form-actions" style="border-top:0; padding-top:0; margin-top:12px;">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Guardar</button>
                @if($editing->exists)<a class="btn btn-secondary" href="{{ route('clinic.companies.index') }}">Cancelar</a>@endif
            </div>
        </form>
    @endif

    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%;">
            <thead><tr><th>Empresa</th><th>Razón social</th><th>Giro</th><th>Domicilio</th><th>Teléfono</th><th>Estado</th>@if($canEdit)<th></th>@endif</tr></thead>
            <tbody>
                @forelse($companies as $company)
                    <tr>
                        <td><strong>{{ $company->name }}</strong></td>
                        <td>{{ $company->legal_name ?: '—' }}</td>
                        <td>{{ $company->business_type ?: '—' }}</td>
                        <td>{{ $company->address ?: '—' }}</td>
                        <td>{{ $company->phone ?: '—' }}</td>
                        <td><span class="pill {{ $company->active ? 'pill-ok' : 'pill-warn' }}">{{ $company->active ? 'Activa' : 'Inactiva' }}</span></td>
                        @if($canEdit)<td class="table-actions"><a class="btn btn-sm btn-outline-primary" href="{{ route('clinic.companies.index', ['editar' => $company->id]) }}">Editar</a></td>@endif
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">No hay empresas registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
