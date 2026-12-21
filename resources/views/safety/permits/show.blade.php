@extends('layouts.app')

@section('content')
@php($model = \App\Models\WorkPermit::class)
<div class="card" style="margin-bottom:16px;">
    <div class="page-head">
        <div><h2>Permiso {{ $permit->folio }}</h2><p>@include('safety.permits.status') {{ $permit->typeLabels() }}</p></div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('safety.permits.index') }}"><i class="bi bi-arrow-left"></i> Permisos</a>
            <a class="btn btn-secondary" href="{{ route('safety.permits.print', $permit) }}" target="_blank"><i class="bi bi-printer"></i> Imprimir</a>
            @if($canEdit && $permit->status === $model::DRAFT)<a class="btn btn-primary" href="{{ route('safety.permits.edit', $permit) }}"><i class="bi bi-pencil"></i> Editar</a>@endif
        </div>
    </div>
    <p style="white-space:pre-line;">{{ $permit->description }}</p>
    <p><strong>Lugar:</strong> {{ $permit->place }} · <strong>Supervisor:</strong> {{ $permit->supervisor }}@if($permit->contractor) · <strong>Contratista:</strong> {{ $permit->contractor }}@endif</p>
    <p><strong>Horario:</strong> {{ $permit->starts_at->format('d/m/Y H:i') }} a {{ $permit->ends_at->format('d/m/Y H:i') }}</p>
    <p><strong>Personal ({{ count($permit->workers) }}):</strong> {{ implode(', ', $permit->workers) }}</p>
    @if($permit->notes)<p style="white-space:pre-line;"><strong>Medidas adicionales:</strong> {{ $permit->notes }}</p>@endif
    <p class="text-muted">Elaboró {{ $permit->user?->name ?? '—' }}@if($permit->authorized_at) · Autorizó {{ $permit->authorizer?->name ?? '—' }} el {{ $permit->authorized_at->format('d/m/Y H:i') }}@endif</p>
    @if($permit->closed_at)
        <p style="white-space:pre-line;"><strong>{{ $permit->status === $model::CLOSED ? 'Cierre' : 'Cancelación' }} {{ $permit->closed_at->format('d/m/Y H:i') }}:</strong> {{ $permit->closing_notes ?? 'Sin observaciones.' }}
        @if($permit->closing_photo_path)<a href="{{ route('safety.permits.photo', $permit) }}" target="_blank">Ver foto</a>@endif</p>
    @endif
</div>

@if($permit->status === $model::DRAFT)
    <div class="card" style="margin-bottom:16px;">
        <h3 class="section-title"><i class="bi bi-pen"></i> Autorización</h3>
        @if($blockers = $permit->blockers())
            <ul>@foreach($blockers as $blocker)<li>{{ $blocker }}</li>@endforeach</ul>
        @elseif($canAuthorize)
            <form method="POST" action="{{ route('safety.permits.authorize', $permit) }}">
                @csrf @method('PATCH')
                <p>Verifica las condiciones en el lugar y firma dentro del recuadro.</p>
                <canvas data-sign-pad aria-label="Recuadro de firma" style="width:100%; max-width:460px; height:150px; border:1px dashed #9ca3af; border-radius:8px; touch-action:none; background:#fff; display:block;"></canvas>
                <input type="hidden" name="signature" data-sign-value data-required>
                <div class="form-actions" style="justify-content:flex-start;"><button type="button" class="btn btn-secondary" data-sign-clear>Borrar firma</button><button class="btn btn-primary" type="submit">Autorizar</button></div>
            </form>
        @else
            <p>Listo para que Seguridad lo autorice.</p>
        @endif
    </div>
@elseif($permit->status === $model::AUTHORIZED && $canEdit)
    <div class="card" style="margin-bottom:16px;">
        <h3 class="section-title"><i class="bi bi-check2-square"></i> Cerrar al terminar</h3>
        <form method="POST" action="{{ route('safety.permits.close', $permit) }}" enctype="multipart/form-data">
            @csrf @method('PATCH')
            <label class="check-inline"><input type="checkbox" name="safe" value="1" required> El trabajo terminó y el área quedó limpia, segura y sin fuego.</label>
            <div class="form-grid" style="margin-top:8px;">
                <div class="span-2"><label for="closing_notes">Observaciones</label><textarea id="closing_notes" name="closing_notes" rows="2" maxlength="1000"></textarea></div>
                <div><label for="closing_photo">Foto del área</label><input type="file" id="closing_photo" name="closing_photo" accept="image/*" class="js-photo-resize"></div>
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Cerrar permiso</button></div>
        </form>
    </div>
@endif

<div class="card" style="margin-bottom:16px;">
    <h3 class="section-title"><i class="bi bi-list-check"></i> Lista de verificación</h3>
    @foreach(collect($permit->checklist)->groupBy('group') as $group => $points)
        <strong>{{ $model::TYPES[$group] ?? 'Medidas generales' }}</strong>
        <table class="table table-sm align-middle" style="width:100%"><tbody>
            @foreach($points as $point)
                <tr><td>{{ $point['text'] }}</td><td style="width:110px; text-align:right;"><span class="pill {{ ['si' => 'pill-ok', 'na' => 'pill-info', 'no' => 'pill-danger', '' => 'pill-warn'][$point['answer']] }}">{{ $model::ANSWERS[$point['answer']] ?? 'Falta' }}</span></td></tr>
            @endforeach
        </tbody></table>
    @endforeach
</div>

@if($canEdit && in_array($permit->status, [$model::DRAFT, $model::AUTHORIZED], true))
    <details class="card">
        <summary style="cursor:pointer; font-weight:600;">{{ $permit->status === $model::AUTHORIZED ? 'Suspender el trabajo' : 'Cancelar el permiso' }}</summary>
        <form method="POST" action="{{ route('safety.permits.cancel', $permit) }}" style="margin-top:12px;">
            @csrf @method('PATCH')
            <label for="reason">Motivo *</label><input id="reason" name="reason" maxlength="1000" required>
            <div class="form-actions"><button class="btn btn-secondary" type="submit">Confirmar</button></div>
        </form>
    </details>
@endif
@include('partials.photo-resize-script')
@push('scripts')@include('equipment-custodies.partials.sign-pad-script')@endpush
@endsection
