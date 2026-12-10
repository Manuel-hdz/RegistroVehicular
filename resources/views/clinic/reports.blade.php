@extends('layouts.app')

@section('content')
@php($types = \App\Support\MedicalExamForm::EXAM_TYPES)
@php($titles = ['examenes' => 'Exámenes médicos por empresa', 'semanal' => 'Actividad diaria', 'resultados' => 'Resultados de exámenes periódicos'])
<div class="card">
    <div class="page-head">
        <div>
            <h2>Reportes de clínica</h2>
            <p>{{ $titles[$report] }} del {{ $from->format('d/m/Y') }} al {{ $to->format('d/m/Y') }}.</p>
        </div>
        <div class="page-actions"><button class="btn btn-secondary" type="button" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button></div>
    </div>
    @include('clinic.partials.tabs')

    <form method="GET" action="{{ route('clinic.reports') }}" class="filter-bar">
        <div>
            <label>Reporte</label>
            <select name="reporte">@foreach($titles as $key => $label)<option value="{{ $key }}" @selected($report === $key)>{{ $label }}</option>@endforeach</select>
        </div>
        <div><label>Desde</label><input type="date" name="desde" value="{{ $from->toDateString() }}"></div>
        <div><label>Hasta</label><input type="date" name="hasta" value="{{ $to->toDateString() }}"></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit">Generar</button></div>
    </form>

    @if($report === 'examenes')
        <div class="stat-grid" style="margin-bottom:14px;">
            <div class="stat-tile"><span>Total</span><strong>{{ $exams->count() }}</strong></div>
            @foreach($types as $key => $label)<div class="stat-tile"><span>{{ $label }}</span><strong>{{ $exams->where('exam_type', $key)->count() }}</strong></div>@endforeach
        </div>
        <h3 class="section-title">Por empresa</h3>
        <div class="table-responsive" style="margin-bottom:16px;">
            <table class="table table-sm table-striped align-middle" style="width:100%;">
                <thead><tr><th>Empresa</th>@foreach($types as $label)<th class="text-end">{{ $label }}</th>@endforeach<th class="text-end">Total</th></tr></thead>
                <tbody>
                    @forelse($exams->groupBy(fn ($e) => $e->company ?: 'SIN EMPRESA')->sortKeys() as $company => $rows)
                        <tr><td>{{ $company }}</td>@foreach($types as $key => $label)<td class="text-end">{{ $rows->where('exam_type', $key)->count() }}</td>@endforeach<td class="text-end"><strong>{{ $rows->count() }}</strong></td></tr>
                    @empty
                        <tr><td colspan="{{ count($types) + 2 }}" class="empty-row">No hay exámenes en el periodo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <h3 class="section-title">Detalle</h3>
        <div class="table-responsive">
            <table class="table table-sm table-striped align-middle" style="width:100%;">
                <thead><tr><th>Folio</th><th>Fecha</th><th>Nombre</th><th>Tipo</th><th>Empresa</th><th>Puesto</th></tr></thead>
                <tbody>
                    @foreach($exams as $exam)
                        <tr><td><a href="{{ route('clinic.show', $exam) }}">{{ $exam->folio }}</a></td><td>{{ $exam->examined_on->format('d/m/Y') }}</td><td>{{ $exam->full_name }}</td>
                            <td>{{ $types[$exam->exam_type] ?? $exam->exam_type }}</td><td>{{ $exam->company ?: '—' }}</td><td>{{ $exam->position ?: '—' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif($report === 'semanal')
        <div class="table-responsive">
            <table class="table table-sm table-striped align-middle" style="width:100%;">
                <thead><tr><th>Fecha</th>@foreach($types as $label)<th class="text-end">{{ $label }}</th>@endforeach<th class="text-end">Total</th></tr></thead>
                <tbody>
                    @forelse($exams->groupBy(fn ($e) => $e->examined_on->toDateString()) as $day => $rows)
                        <tr><td>{{ \Illuminate\Support\Carbon::parse($day)->format('d/m/Y') }}</td>@foreach($types as $key => $label)<td class="text-end">{{ $rows->where('exam_type', $key)->count() }}</td>@endforeach<td class="text-end"><strong>{{ $rows->count() }}</strong></td></tr>
                    @empty
                        <tr><td colspan="{{ count($types) + 2 }}" class="empty-row">No hay exámenes en el periodo.</td></tr>
                    @endforelse
                </tbody>
                @if($exams->isNotEmpty())
                    <tfoot><tr><th>Total</th>@foreach($types as $key => $label)<th class="text-end">{{ $exams->where('exam_type', $key)->count() }}</th>@endforeach<th class="text-end">{{ $exams->count() }}</th></tr></tfoot>
                @endif
            </table>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-sm table-striped align-middle" style="width:100%;">
                <thead><tr><th>Folio</th><th>Fecha</th><th>Nombre</th><th>Resultado</th><th>Recomendación</th><th>IMSS</th></tr></thead>
                <tbody>
                    @forelse($exams as $exam)
                        <tr><td><a href="{{ route('clinic.show', $exam) }}">{{ $exam->folio }}</a></td><td style="white-space:nowrap;">{{ $exam->examined_on->format('d/m/Y') }}</td><td>{{ $exam->full_name }}</td>
                            <td>{{ $exam->value('resultado', 'resultado') ?: '—' }}</td><td>{{ $exam->value('resultado', 'recomendacion') ?: '—' }}</td><td>{{ $exam->value('resultado', 'imss') ?: '—' }}</td></tr>
                    @empty
                        <tr><td colspan="6" class="empty-row">No hay exámenes periódicos en el periodo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
