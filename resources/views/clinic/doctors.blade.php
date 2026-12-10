@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Médico ocupacional designado</h2>
            <p>El médico designado firma todos los exámenes del año en curso. Al cambiarlo, los exámenes de {{ now()->year }} pasan a su nombre.</p>
        </div>
    </div>
    @include('clinic.partials.tabs')

    @if($canEdit)
        <form method="POST" action="{{ route('clinic.doctors.store') }}" class="panel-soft" style="margin-bottom:16px;">
            @csrf
            <h3 class="section-title"><i class="bi bi-person-plus"></i> Registrar médico</h3>
            <div class="form-grid">
                <div><label for="name">Nombre completo *</label><input id="name" name="name" value="{{ old('name') }}" maxlength="120" required></div>
                <div><label for="license">Cédula profesional</label><input id="license" name="license" value="{{ old('license') }}" maxlength="30"></div>
            </div>
            <div class="form-actions" style="border-top:0; padding-top:0; margin-top:12px;">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Guardar</button>
            </div>
        </form>
    @endif

    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%;">
            <thead><tr><th>Médico</th><th>Cédula profesional</th><th>Estado</th>@if($canEdit)<th></th>@endif</tr></thead>
            <tbody>
                @forelse($doctors as $doctor)
                    <tr>
                        <td><strong>{{ $doctor->name }}</strong></td>
                        <td>{{ $doctor->license ?: '—' }}</td>
                        <td>@if($doctor->designated)<span class="pill pill-ok">Designado actual</span>@else — @endif</td>
                        @if($canEdit)
                            <td class="table-actions">
                                @unless($doctor->designated)
                                    <form method="POST" action="{{ route('clinic.doctors.designate', $doctor) }}" onsubmit="return confirm('¿Designar a {{ $doctor->name }}? Los exámenes de {{ now()->year }} quedarán a su nombre.')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Designar como actual</button>
                                    </form>
                                @endunless
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-row">No hay médicos registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
