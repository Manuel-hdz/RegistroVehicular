@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Mecánicos</h2>
            <p>Personal de taller enlazado con RH. El costo por hora es el sueldo diario del expediente entre las horas de su jornada.</p>
        </div>
        @if($canEdit)
            <div class="page-actions">
                <form method="POST" action="{{ route('mechanics.sync') }}">
                    @csrf
                    <button class="btn btn-outline-primary" type="submit"><i class="bi bi-arrow-repeat"></i> Actualizar desde RH{{ $pending ? ' ('.$pending.' por agregar)' : '' }}</button>
                </form>
                <a href="{{ route('mechanics.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo mecánico</a>
            </div>
        @endif
    </div>
    <div class="table-responsive">
    <table class="table table-striped align-middle" style="width:100%">
        <thead><tr><th>Nombre</th><th>Número</th><th>Puesto</th><th style="text-align:right;">Salario diario</th><th style="text-align:right;">Jornada</th><th style="text-align:right;">Costo por hora</th><th>Estado</th><th></th></tr></thead>
        <tbody>
            @forelse($mechanics as $m)
                <tr>
                    <td>{{ $m->personnel?->full_name ?? $m->name }}</td>
                    <td>{{ $m->personnel?->employee_number ?? '-' }}</td>
                    <td>{{ $m->personnel?->position ?? '-' }}</td>
                    <td style="text-align:right;">
                        ${{ number_format($m->effectiveDailySalary(), 2) }}
                        <div class="text-soft" style="font-size:12px;">{{ $m->personnel?->daily_salary > 0 ? 'de RH' : 'capturado aquí' }}</div>
                    </td>
                    <td style="text-align:right;">{{ $m->workdayHours() }} h</td>
                    <td style="text-align:right;"><strong>${{ number_format($m->hourlyCost(), 2) }}</strong></td>
                    <td><span class="pill {{ $m->active ? 'pill-ok' : 'pill-warn' }}">{{ $m->active ? 'Activo' : 'Inactivo' }}</span></td>
                    <td>@if($canEdit)<div class="table-actions"><a class="btn btn-secondary" href="{{ route('mechanics.edit', $m) }}">Editar</a> @include('partials.delete-record', ['deletableRecord' => $m])</div>@endif</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty-row">No hay mecánicos. Usa «Actualizar desde RH» para traer al personal con puesto de mecánico.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
    <div class="pager">{{ $mechanics->links() }}</div>
</div>
@endsection
