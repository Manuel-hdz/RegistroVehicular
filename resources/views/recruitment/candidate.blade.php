@extends('layouts.app')

@section('content')
@include('recruitment.tabs')
@php
    $field = fn (string $label, $value, string $class = '') => new \Illuminate\Support\HtmlString('<div class="'.$class.'"><dt>'.e($label).'</dt><dd class="'.(filled($value) ? '' : 'empty').'">'.e(filled($value) ? $value : 'Sin capturar').'</dd></div>');
    $f1 = $candidate->f1Data();
    $received = old('documents', $candidate->documents_received ?? []);
@endphp
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $candidate->full_name }} <span class="pill {{ ['en_proceso' => 'pill-info', 'contratado' => 'pill-ok', 'rechazado' => 'pill-danger'][$candidate->status] ?? '' }}">{{ $candidate::STATUSES[$candidate->status] }}{{ $candidate->status_on ? ' · '.$candidate->status_on->format('d/m/Y') : '' }}</span></h2>
            <p>{{ $candidate->unit->name }} · {{ $candidate->position }}{{ $candidate->vacancy ? ' · Requisición '.$candidate->vacancy->folio : ' · Sin vacante' }}</p>
        </div>
        <div class="page-actions">
            <button class="btn btn-outline-primary" type="button" data-copy="{{ collect($f1)->map(fn ($v, $k) => $k.': '.$v)->implode("\n") }}"><i class="bi bi-clipboard"></i> Copiar datos para F1</button>
            <button class="btn btn-outline-primary" type="button" data-copy="{{ implode("\t", $f1) }}" title="Una celda por dato, para pegar en Excel"><i class="bi bi-table"></i> Copiar como fila</button>
            @if($canEdit)<a class="btn btn-primary" href="{{ route('recruitment.candidates.edit', $candidate) }}"><i class="bi bi-pencil-square"></i> Editar</a>@endif
        </div>
    </div>
    @if($existing)
        <div class="alert alert-warning" role="alert"><i class="bi bi-person-exclamation"></i> Esta CURP ya tiene expediente: <strong>{{ $existing->full_name }}</strong>, No. {{ $existing->employee_number }} ({{ $existing->active ? 'activo' : 'baja'.($existing->terminated_at ? ' el '.$existing->terminated_at->format('d/m/Y') : '') }}).</div>
    @endif
    @if($candidate->status === 'contratado')
        <div class="panel-soft" style="margin-bottom:16px; display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
            @if($candidate->personnel)
                <span><i class="bi bi-check-circle"></i> Dado de alta en Personal con el No. {{ $candidate->personnel->employee_number }}.</span>
                @if(auth()->user()->canAccessModule('rrhh'))<a class="btn btn-sm btn-outline-primary" href="{{ route('personnel.index', ['personnel_id' => $candidate->personnel_id, 'estado' => 'todos']) }}">Ver expediente</a>@endif
            @elseif(! $canHire)
                <span>Contratado. Falta que Recursos Humanos lo dé de alta en Personal.</span>
            @elseif($existing)
                <span>Es reingreso: usa su expediente anterior en lugar de crear otro.</span>
                <form method="POST" action="{{ route('recruitment.candidates.link', $candidate) }}" style="margin:0;">@csrf<button class="btn btn-sm btn-primary" type="submit">Ligar a su expediente</button></form>
            @else
                <span>Contratado. Falta darlo de alta en Personal.</span>
                <a class="btn btn-sm btn-primary" href="{{ route('personnel.create', ['candidato' => $candidate->id]) }}"><i class="bi bi-person-plus"></i> Dar de alta en Personal</a>
            @endif
        </div>
    @endif
    <dl class="info-list">
        @foreach($f1 as $label => $value)
            @continue($label === 'Nombre')
            {{ $field($label, $value, $label === 'Domicilio' ? 'wide' : '') }}
        @endforeach
        @if($candidate->notes){{ $field('Observaciones', $candidate->notes, 'wide') }}@endif
    </dl>
</div>

<div class="card">
    <h3 class="section-title"><i class="bi bi-list-check"></i> Seguimiento</h3>
    <form method="POST" action="{{ route('recruitment.candidates.stages', $candidate) }}">
        @csrf
        @method('PUT')
        <fieldset @disabled(! $canEdit) style="border:0; padding:0; margin:0; min-width:0;">
            <div class="table-responsive">
                <table class="table align-middle" style="width:100%;">
                    <thead><tr><th>Etapa</th><th>Fecha</th><th>Resultado</th><th>Nota</th></tr></thead>
                    <tbody>
                        @foreach($candidate::STAGES as $key => $label)
                            @if($key === 'medicos')
                                <tr>
                                    <td><strong>{{ $label }}</strong></td>
                                    <td colspan="2">@include('recruitment.stage', ['info' => $candidate->stageInfo('medicos')])</td>
                                    <td>@if($canEdit && ! $candidate->personnel_id && in_array($candidate->status, ['en_proceso', 'contratado'], true))<a href="{{ route('recruitment.exams.index', ['candidato' => $candidate->id]) }}">Programar examen</a>@else<span class="text-soft">Se toma de Médicos.</span>@endif</td>
                                </tr>
                            @else
                                @php($row = $candidate->stages->firstWhere('stage', $key))
                                <tr>
                                    <td><strong>{{ $label }}</strong></td>
                                    <td><input type="date" name="stages[{{ $key }}][stage_on]" value="{{ old("stages.$key.stage_on", $row?->stage_on->format('Y-m-d')) }}" aria-label="Fecha de {{ $label }}"></td>
                                    <td><select name="stages[{{ $key }}][result]" aria-label="Resultado de {{ $label }}">@foreach($candidate::RESULTS as $value => $text)<option value="{{ $value }}" @selected(old("stages.$key.result", $row?->result ?? 'pendiente') === $value)>{{ $text }}</option>@endforeach</select></td>
                                    <td><input name="stages[{{ $key }}][notes]" value="{{ old("stages.$key.notes", $row?->notes) }}" maxlength="255" aria-label="Nota de {{ $label }}"></td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
            <h3 class="section-title" style="margin-top:12px;"><i class="bi bi-folder2-open"></i> Requisitos del expediente entregados</h3>
            <div class="check-grid">
                @foreach(collect(\App\Models\PersonnelDocument::TYPES)->except('otros') as $type => $label)
                    <label class="check-card"><input type="checkbox" name="documents[]" value="{{ $type }}" @checked(in_array($type, $received, true))> {{ $label }}</label>
                @endforeach
            </div>
        </fieldset>
        @if($canEdit)<div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar seguimiento</button></div>@endif
    </form>
</div>

@if($canEdit)
    <div class="card">
        <h3 class="section-title"><i class="bi bi-flag"></i> Estado del postulante</h3>
        <form method="POST" action="{{ route('recruitment.candidates.status', $candidate) }}" class="filter-bar" style="margin:0;">
            @csrf
            @method('PATCH')
            <div><label for="status">Estado</label><select id="status" name="status">@foreach($candidate::STATUSES as $key => $label)<option value="{{ $key }}" @selected(old('status', $candidate->status) === $key)>{{ $label }}</option>@endforeach</select></div>
            <div><label for="status_on">Fecha</label><input type="date" id="status_on" name="status_on" value="{{ old('status_on', ($candidate->status_on ?? today())->format('Y-m-d')) }}" max="{{ today()->toDateString() }}" required></div>
            <div class="filter-actions"><button class="btn btn-primary" type="submit">Cambiar estado</button></div>
        </form>
    </div>
@endif

@if($canDelete)
    <div class="card">
        <details class="danger-zone">
            <summary>Eliminar postulante</summary>
            <form method="POST" action="{{ route('recruitment.candidates.destroy', $candidate) }}" onsubmit="return confirm('¿Eliminar al postulante, su seguimiento y sus citas médicas? No se puede deshacer.');">
                @csrf
                @method('DELETE')
                <button class="btn btn-danger" type="submit"><i class="bi bi-trash"></i> Eliminar</button>
            </form>
        </details>
    </div>
@endif
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-copy]').forEach(button => button.addEventListener('click', async () => {
        const label = button.innerHTML;
        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            button.innerHTML = '<i class="bi bi-check-lg"></i> Copiado';
        } catch (error) {
            button.innerHTML = '<i class="bi bi-x-lg"></i> No se pudo copiar';
        }
        setTimeout(() => { button.innerHTML = label; }, 1800);
    }));
</script>
@endpush
