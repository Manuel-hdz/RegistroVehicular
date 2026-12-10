@extends('layouts.app')

@php($explosives = old('explosives', $advance->explosives->map(fn ($e) => ['product' => $e->product, 'quantity' => $e->quantity])->all() ?: [['product' => '', 'quantity' => '']]))

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $advance->exists ? 'Editar avance '.$advance->folio : 'Registrar avance de obra' }}</h2>
            <p>Un registro por obra y turno.</p>
        </div>
    </div>

    <form method="POST" action="{{ $advance->exists ? route('mine.update', $advance) : route('mine.store') }}">
        @csrf
        @if($advance->exists) @method('PUT') @endif

        <section class="form-section">
            <h3><i class="bi bi-geo"></i> Obra</h3>
            <div class="form-grid">
                <div><label for="advanced_on">Fecha *</label><input type="date" id="advanced_on" name="advanced_on" value="{{ old('advanced_on', $advance->advanced_on?->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
                <div>
                    <label for="shift">Turno</label>
                    <select id="shift" name="shift"><option value="">—</option>@foreach(\App\Models\Repair::SHIFTS as $key => $label)<option value="{{ $key }}" @selected(old('shift', $advance->shift) === $key)>{{ $label }}</option>@endforeach</select>
                </div>
                <div><label for="client">Cliente</label><input id="client" name="client" list="clientList" value="{{ old('client', $advance->client) }}" maxlength="60"></div>
                <div><label for="area">Área / unidad</label><input id="area" name="area" list="areaList" value="{{ old('area', $advance->area) }}" maxlength="60"></div>
                <div><label for="block">Bloque</label><input id="block" name="block" list="blockList" value="{{ old('block', $advance->block) }}" maxlength="60"></div>
                <div><label for="work">Obra / frente *</label><input id="work" name="work" list="workList" value="{{ old('work', $advance->work) }}" maxlength="120" required></div>
            </div>
            <datalist id="clientList">@foreach($places->pluck('client')->filter()->unique() as $v)<option value="{{ $v }}">@endforeach</datalist>
            <datalist id="areaList">@foreach($places->pluck('area')->filter()->unique() as $v)<option value="{{ $v }}">@endforeach</datalist>
            <datalist id="blockList">@foreach($places->pluck('block')->filter()->unique() as $v)<option value="{{ $v }}">@endforeach</datalist>
            <datalist id="workList">@foreach($places->pluck('work')->filter()->unique()->sort() as $v)<option value="{{ $v }}">@endforeach</datalist>
        </section>

        <section class="form-section">
            <h3><i class="bi bi-rulers"></i> Avance, voladura y barrenación</h3>
            <div class="form-grid" style="grid-template-columns:repeat(auto-fit, minmax(150px, 1fr));">
                <div><label for="advance">Avance (m) *</label><input type="number" step="0.01" min="0" id="advance" name="advance" value="{{ old('advance', $advance->advance) }}" required></div>
                <div><label for="section">Machote</label><input type="number" step="0.1" min="0" id="section" name="section" value="{{ old('section', $advance->section) }}"></div>
                <div><label for="shots">Disparos</label><input type="number" min="0" id="shots" name="shots" value="{{ old('shots', $advance->shots) }}"></div>
                <div><label for="hole_length">Long. de barreno (pies)</label><input type="number" step="0.1" min="0" id="hole_length" name="hole_length" value="{{ old('hole_length', $advance->hole_length) }}"></div>
                <div><label for="holes_drilled">Barrenos dados</label><input type="number" min="0" id="holes_drilled" name="holes_drilled" value="{{ old('holes_drilled', $advance->holes_drilled) }}"></div>
                <div><label for="anchors">Anclas</label><input type="number" min="0" id="anchors" name="anchors" value="{{ old('anchors', $advance->anchors) }}"></div>
                <div style="grid-column:1 / -1;"><label for="notes">Observaciones</label><input id="notes" name="notes" value="{{ old('notes', $advance->notes) }}" maxlength="300"></div>
            </div>
        </section>

        <section class="form-section">
            <h3><i class="bi bi-fire"></i> Explosivos</h3>
            <table class="table table-sm align-middle" style="width:100%; max-width:640px;" id="explosivesTable">
                <thead><tr><th>Producto</th><th style="width:160px;">Cantidad</th><th></th></tr></thead>
                <tbody>
                    @foreach($explosives as $i => $e)
                        <tr>
                            <td><input name="explosives[{{ $i }}][product]" list="explosiveList" value="{{ $e['product'] ?? '' }}" maxlength="60" aria-label="Producto"></td>
                            <td><input type="number" step="0.01" min="0" name="explosives[{{ $i }}][quantity]" value="{{ $e['quantity'] ?? '' }}" aria-label="Cantidad"></td>
                            <td><button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove-row title="Quitar" aria-label="Quitar"><i class="bi bi-x-lg"></i></button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <datalist id="explosiveList">@foreach(\App\Models\MineAdvance::EXPLOSIVES as $name => $unit)<option value="{{ $name }}">{{ $unit }}</option>@endforeach</datalist>
            <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="explosivesTable"><i class="bi bi-plus-lg"></i> Agregar explosivo</button>
        </section>

        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ route('mine.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection

@include('partials.row-repeater-script')
