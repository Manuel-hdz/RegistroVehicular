@extends('layouts.app')

@php($findings = old('findings', $inspection->findings->map(fn ($f) => [...$f->only(['id', 'area', 'place', 'finding', 'responsible', 'correction']), 'due_on' => $f->due_on?->toDateString()])->all() ?: [['finding' => '']]))

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $inspection->exists ? 'Editar recorrido '.$inspection->folio : 'Nuevo recorrido de seguridad' }}</h2>
            <p>Anota cada anomalía encontrada; quedan abiertas hasta que se registra su corrección.</p>
        </div>
    </div>

    <form method="POST" action="{{ $inspection->exists ? route('safety.inspections.update', $inspection) : route('safety.inspections.store') }}" enctype="multipart/form-data">
        @csrf
        @if($inspection->exists) @method('PUT') @endif

        <section class="form-section">
            <h3><i class="bi bi-signpost-2"></i> Recorrido</h3>
            <div class="form-grid">
                <div><label for="inspected_on">Fecha *</label><input type="date" id="inspected_on" name="inspected_on" value="{{ old('inspected_on', $inspection->inspected_on?->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
                <div><label for="responsible">Responsable *</label><input id="responsible" name="responsible" value="{{ old('responsible', $inspection->responsible ?? auth()->user()->name) }}" maxlength="120" required></div>
                <div style="grid-column:1 / -1;"><label for="notes">Observaciones</label><input id="notes" name="notes" value="{{ old('notes', $inspection->notes) }}" maxlength="500"></div>
            </div>
        </section>

        <section class="form-section">
            <h3><i class="bi bi-exclamation-triangle"></i> Anomalías</h3>
            @error('findings')<div class="text-danger" style="margin-bottom:8px;">Agrega al menos una anomalía.</div>@enderror
            @if($errors->any())<div class="text-danger" style="margin-bottom:8px;">Si habías elegido fotos, vuelve a elegirlas: el navegador no las conserva.</div>@endif
            <p class="form-hint">Las fotos son opcionales: una de la anomalía y otra de cómo quedó. Si eliges otra, reemplaza a la anterior.</p>
            <div class="table-responsive">
                <table class="table table-sm align-middle" style="width:100%;" id="findingsTable">
                    <thead><tr><th style="min-width:110px;">Área</th><th style="min-width:100px;">Lugar</th><th style="min-width:210px;">Anomalía</th><th style="min-width:130px;">Responsable</th><th style="width:150px;">Fecha compromiso</th><th style="min-width:210px;">Corrección (si ya se hizo)</th><th></th></tr></thead>
                    <tbody>
                        @foreach($findings as $i => $f)
                            <tr>
                                <td><input type="hidden" name="findings[{{ $i }}][id]" value="{{ $f['id'] ?? '' }}"><input name="findings[{{ $i }}][area]" value="{{ $f['area'] ?? '' }}" maxlength="80" aria-label="Área" placeholder="Planta, nivel 610…"></td>
                                <td><input name="findings[{{ $i }}][place]" value="{{ $f['place'] ?? '' }}" maxlength="80" aria-label="Lugar"></td>
                                <td><textarea name="findings[{{ $i }}][finding]" rows="2" maxlength="2000" aria-label="Anomalía">{{ $f['finding'] ?? '' }}</textarea>
                                    <input type="file" name="findings[{{ $i }}][photo]" accept="image/*" class="js-photo-resize" aria-label="Foto de la anomalía" style="margin-top:4px;">
                                    @include('safety.partials.photo', ['f' => $inspection->findings->firstWhere('id', $f['id'] ?? null), 'side' => 'anomalia'])</td>
                                <td><input name="findings[{{ $i }}][responsible]" value="{{ $f['responsible'] ?? '' }}" maxlength="120" aria-label="Responsable de corregir"></td>
                                <td><input type="date" name="findings[{{ $i }}][due_on]" value="{{ $f['due_on'] ?? '' }}" aria-label="Fecha compromiso"></td>
                                <td><textarea name="findings[{{ $i }}][correction]" rows="2" maxlength="2000" aria-label="Corrección">{{ $f['correction'] ?? '' }}</textarea>
                                    <input type="file" name="findings[{{ $i }}][correction_photo]" accept="image/*" class="js-photo-resize" aria-label="Foto de la corrección" style="margin-top:4px;">
                                    @include('safety.partials.photo', ['f' => $inspection->findings->firstWhere('id', $f['id'] ?? null), 'side' => 'correccion'])</td>
                                <td><button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove-row title="Quitar" aria-label="Quitar"><i class="bi bi-x-lg"></i></button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="findingsTable"><i class="bi bi-plus-lg"></i> Agregar anomalía</button>
        </section>

        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ $inspection->exists ? route('safety.inspections.show', $inspection) : route('safety.inspections.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection

@include('partials.row-repeater-script')
@include('partials.photo-resize-script')
