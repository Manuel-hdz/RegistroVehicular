@extends('layouts.app')

@section('content')
@php($model = \App\Models\WorkPermit::class)
@php($types = old('types', $permit->types))
@php($workers = array_values(old('workers', $permit->workers)) ?: [''])
@php($saved = collect($permit->checklist)->mapWithKeys(fn ($point) => [$point['group'].'|'.$point['text'] => $point['answer']]))
<div class="card">
    <div class="page-head"><div><h2>{{ $permit->exists ? 'Editar permiso '.$permit->folio : 'Nuevo permiso de trabajo' }}</h2><p>Se puede guardar incompleto; para autorizarlo, todos los puntos deben estar en «Sí» o «No aplica».</p></div></div>
    <form method="POST" action="{{ $permit->exists ? route('safety.permits.update', $permit) : route('safety.permits.store') }}">
        @csrf
        @if($permit->exists) @method('PUT') @endif
        <section class="form-section">
            <h3><i class="bi bi-exclamation-triangle"></i> Tipo de trabajo *</h3>
            <div style="display:flex; flex-wrap:wrap; gap:0 24px;">
            @foreach($model::TYPES as $key => $label)
                <label class="check-inline"><input type="checkbox" name="types[]" value="{{ $key }}" data-permit-type @checked(in_array($key, $types, true))> {{ $label }}</label>
            @endforeach
            </div>
        </section>
        <section class="form-section">
            <h3><i class="bi bi-cone-striped"></i> Trabajo</h3>
            <div class="form-grid">
                <div class="wide"><label for="description">Trabajo por realizar y riesgos *</label><textarea id="description" name="description" rows="3" maxlength="1000" required>{{ old('description', $permit->description) }}</textarea></div>
                <div><label for="place">Lugar *</label><input id="place" name="place" value="{{ old('place', $permit->place) }}" maxlength="120" required></div>
                <div><label for="supervisor">Supervisor del trabajo *</label><input id="supervisor" name="supervisor" value="{{ old('supervisor', $permit->supervisor) }}" maxlength="120" list="people" required></div>
                <div><label for="contractor">Contratista</label><input id="contractor" name="contractor" value="{{ old('contractor', $permit->contractor) }}" maxlength="120" placeholder="Solo si es empresa externa"></div>
                <div><label for="starts_at">Inicio *</label><input type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at', $permit->starts_at->format('Y-m-d\TH:i')) }}" required></div>
                <div><label for="ends_at">Término *</label><input type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at', $permit->ends_at->format('Y-m-d\TH:i')) }}" required></div>
                <div class="wide"><label for="notes">Medidas adicionales</label><textarea id="notes" name="notes" rows="2" maxlength="1000">{{ old('notes', $permit->notes) }}</textarea></div>
            </div>
        </section>
        <section class="form-section">
            <h3><i class="bi bi-people"></i> Personal que hará el trabajo *</h3>
            <datalist id="people">@foreach($people as $name)<option value="{{ $name }}">@endforeach</datalist>
            <table class="table table-sm" style="width:100%; max-width:560px;" id="workersTable"><tbody>
                @foreach($workers as $i => $name)
                    <tr>
                        <td><input name="workers[{{ $i }}]" value="{{ $name }}" maxlength="120" list="people" aria-label="Nombre" placeholder="Nombre"></td>
                        <td style="width:40px;"><button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove-row aria-label="Quitar"><i class="bi bi-x-lg"></i></button></td>
                    </tr>
                @endforeach
            </tbody></table>
            <button type="button" class="btn btn-sm btn-secondary" data-add-row="workersTable" style="width:auto;"><i class="bi bi-plus-lg"></i> Agregar persona</button>
        </section>
        @foreach($model::CHECKLIST as $group => $points)
            <section class="form-section" data-permit-group="{{ $group }}" @if($group !== 'general' && ! in_array($group, $types, true)) hidden @endif>
                <h3><i class="bi bi-list-check"></i> {{ $model::TYPES[$group] ?? 'Medidas generales' }}</h3>
                @foreach($points as $i => $text)
                    @php($answer = old("answers.$group.$i", $saved[$group.'|'.$text] ?? ''))
                    <fieldset style="display:flex; flex-wrap:wrap; gap:6px 16px; justify-content:space-between; padding:8px 0; border-bottom:1px solid #e5e7eb;">
                        <legend style="float:left; width:auto; flex:1 1 320px; font-size:.95rem; margin:0;">{{ $text }}</legend>
                        <span style="display:flex; gap:16px; white-space:nowrap;">
                            @foreach($model::ANSWERS as $value => $label)<label class="check-inline"><input type="radio" name="answers[{{ $group }}][{{ $i }}]" value="{{ $value }}" @checked($answer === $value)> {{ $label }}</label> @endforeach
                        </span>
                    </fieldset>
                @endforeach
            </section>
        @endforeach
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ $permit->exists ? route('safety.permits.show', $permit) : route('safety.permits.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Guardar</button>
        </div>
    </form>
</div>
@include('partials.row-repeater-script')
@push('scripts')
<script>
    document.querySelectorAll('[data-permit-type]').forEach(function (box) {
        box.addEventListener('change', function () { document.querySelector('[data-permit-group="' + box.value + '"]').hidden = !box.checked; });
    });
</script>
@endpush
@endsection
