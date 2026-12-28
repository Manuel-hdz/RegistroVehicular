@extends('layouts.app')

@section('content')

@push('head-pre')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
@endpush
@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script>
        $(function(){
            if ($.fn.dataTable && $.fn.dataTable.ext && $.fn.dataTable.ext.pager) {
                $.fn.dataTable.ext.pager.numbers_length = 5;
            }
            $('#driversTable').DataTable({
                pageLength: 25,
                order: [[0,'asc']],
                language: { url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' }
            });
        });
    </script>
@endpush

<div class="card">
    <div class="page-head">
        <div>
            <h2>Conductores</h2>
            <p>Personal autorizado para manejar unidades y vigencia de su licencia.</p>
        </div>
        <a href="{{ route('drivers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo conductor</a>
    </div>
    <p class="form-hint">La licencia también se captura en el expediente de Personal; ahí se actualiza este registro.</p>
    @if($overdue || $upcoming || $alertOnly)
        <div class="alert alert-warning d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-person-vcard"></i>
            <span>Hay <strong>{{ $upcoming }}</strong> {{ $upcoming === 1 ? 'licencia próxima a vencer' : 'licencias próximas a vencer' }} (30 días) y <strong>{{ $overdue }}</strong> {{ $overdue === 1 ? 'vencida' : 'vencidas' }}.</span>
            @if($alertOnly)<a class="ms-auto" href="{{ route('drivers.index') }}">Ver todos</a>@else<a class="ms-auto" href="{{ route('drivers.index', ['licencia' => 'alerta']) }}">Ver solo estas</a>@endif
        </div>
    @endif
    @if($missing || $missingOnly)
        <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-exclamation-triangle"></i>
            <span><strong>Falta registrar la licencia</strong> de <strong>{{ $missing }}</strong> {{ $missing === 1 ? 'conductor' : 'conductores' }} con alta provisional. Vigilancia debe pedirles la licencia física.</span>
            @if($missingOnly)<a class="ms-auto" href="{{ route('drivers.index') }}">Ver todos</a>@else<a class="ms-auto" href="{{ route('drivers.index', ['licencia' => 'falta']) }}">Ver solo estos</a>@endif
        </div>
    @endif
    <div class="table-responsive">
    <table id="driversTable" class="table table-striped align-middle" style="width:100%">
        <thead>
            <tr>
                <th>#</th>
                <th>Nombre</th>
                <th>Número</th>
                <th>Tipo de licencia</th>
                <th>Vencimiento</th>
                <th>Activo</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach($drivers as $d)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $d->personnel?->full_name ?? $d->name }}</td>
                    <td>{{ $d->personnel?->employee_number ?? $d->employee_number }}</td>
                    <td>@if($d->license)Tipo {{ $d->license }}@else<span class="pill pill-danger">Falta registro</span>@endif</td>
                    <td data-order="{{ $d->license_expires_at?->format('Y-m-d') }}">{{ optional($d->license_expires_at)->format('d/m/Y') ?? '-' }}
                        @if($d->active && in_array($d->licenseStatus(), ['vencida', 'proxima'], true))<span class="pill {{ $d->licenseStatus() === 'vencida' ? 'pill-danger' : 'pill-warn' }}">{{ $d->licenseStatus() === 'vencida' ? 'Vencida' : 'Por vencer' }}</span>@endif</td>
                    <td>{{ $d->active ? 'Sí' : 'No' }}</td>
                    <td>
                        <div class="table-actions">
                        <a class="btn btn-secondary" href="{{ route('drivers.edit', $d) }}" title="Editar" aria-label="Editar">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                        </a>
                        @auth
                            @if(auth()->user()->role === 'superadmin')
                                <form action="{{ route('drivers.destroy', $d) }}" method="POST" onsubmit="return confirm('¿Eliminar conductor?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-secondary" type="submit" title="Eliminar" aria-label="Eliminar">
                                        <i class="bi bi-trash" aria-hidden="true" style="color:#dc2626;"></i>
                                    </button>
                                </form>
                            @endif
                        @endauth
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>
</div>
@endsection
@push('head-pre')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
@endpush
