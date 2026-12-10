@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Exámenes periódicos</h2>
            <p>Periódicos programados del personal activo, agrupados por unidad.</p>
        </div>
    </div>
    @include('clinic.partials.tabs')

    @forelse($groups as $unit => $exams)
        <h3 class="section-title">{{ $unit }} <span class="text-soft" style="font-weight:400;">({{ $exams->count() }})</span></h3>
        <div class="table-responsive" style="margin-bottom:16px;">
            <table class="table table-sm table-striped align-middle" style="width:100%;">
                <thead><tr><th>Nombre</th><th>Puesto</th><th>Último examen</th><th>Próximo</th>@if($canEdit)<th></th>@endif</tr></thead>
                <tbody>
                    @foreach($exams as $exam)
                        @php($days = (int) now()->startOfDay()->diffInDays($exam->next_exam_on, false))
                        <tr>
                            <td><a href="{{ route('clinic.show', $exam) }}">{{ $exam->full_name }}</a>@if($exam->employee_number)<div class="text-soft" style="font-size:12px;">No. {{ $exam->employee_number }}</div>@endif</td>
                            <td>{{ $exam->position ?: '—' }}</td>
                            <td style="white-space:nowrap;">{{ $exam->examined_on->format('d/m/Y') }}</td>
                            <td style="white-space:nowrap;">
                                <span class="pill {{ $days < 0 ? 'pill-danger' : ($days <= 30 ? 'pill-warn' : 'pill-ok') }}">{{ $exam->next_exam_on->format('d/m/Y') }}</span>
                                <span class="text-soft" style="font-size:12px;">{{ $days < 0 ? 'Pendiente' : ($days <= 30 ? 'Próximo' : 'Programado') }}</span>
                            </td>
                            @if($canEdit)
                                <td class="table-actions">@if($exam->personnel_id)<a class="btn btn-sm btn-outline-primary" href="{{ route('clinic.create', ['personnel_id' => $exam->personnel_id]) }}">Registrar periódico</a>@endif</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <p class="empty-row">No hay exámenes periódicos programados.</p>
    @endforelse
</div>
@endsection
