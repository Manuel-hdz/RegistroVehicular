@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Checklist · {{ $checklist->vehicle->identifier }}
                <span class="pill {{ $checklist->critical_failure ? 'pill-danger' : ($checklist->failures ? 'pill-warn' : 'pill-ok') }}" style="vertical-align:middle;">
                    {{ $checklist->critical_failure ? 'Falla crítica' : ($checklist->failures ? $checklist->failures.' falla(s)' : 'Todo bien') }}</span></h2>
            <p>{{ $checklist->checked_at->format('d/m/Y H:i') }} · {{ $checklist->operator_name }}{{ $checklist->meter_reading !== null ? ' · lectura '.number_format((float) $checklist->meter_reading, 1) : '' }}</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('equipment-qr.show', $checklist->vehicle->identifier) }}"><i class="bi bi-arrow-left"></i> Equipo</a>
            <a class="btn btn-secondary" href="{{ route('checklists.index', ['fecha' => $checklist->checked_at->toDateString()]) }}"><i class="bi bi-list-check"></i> Checklists del día</a>
        </div>
    </div>
    @if($checklist->repair)
        <p><i class="bi bi-clipboard2-pulse"></i> Orden de trabajo: <a href="{{ route('repairs.show', $checklist->repair) }}">{{ $checklist->repair->folio }}</a></p>
    @elseif($checklist->failures && $canWorkOrders)
        <form method="POST" action="{{ route('checklists.work-order', $checklist) }}" style="margin-bottom:12px;">@csrf
            <button class="btn btn-danger" type="submit"><i class="bi bi-clipboard2-pulse"></i> Abrir orden de trabajo con las fallas</button>
        </form>
    @endif
    <table class="table table-sm" style="width:100%;">
        <thead><tr><th>Punto</th><th>Resultado</th><th>Comentario</th></tr></thead>
        <tbody>
            @foreach($checklist->answers as $answer)
                <tr><td>{{ $answer->item_name }} @if($answer->critical)<small class="text-soft">(crítico)</small>@endif</td>
                    <td><span class="pill {{ $answer->ok ? 'pill-ok' : 'pill-danger' }}">{{ $answer->ok ? 'Bien' : 'Falla' }}</span></td>
                    <td>{{ $answer->comment ?: '—' }}</td></tr>
            @endforeach
        </tbody>
    </table>
    @if($checklist->notes)<p><strong>Observaciones:</strong> {{ $checklist->notes }}</p>@endif
    @if($checklist->photo_path)
        <a href="{{ route('checklists.photo', $checklist) }}" target="_blank"><img src="{{ route('checklists.photo', $checklist) }}" alt="Foto del checklist" style="max-width:100%; max-height:360px; border-radius:10px; margin-top:8px;"></a>
    @endif
</div>
@endsection
