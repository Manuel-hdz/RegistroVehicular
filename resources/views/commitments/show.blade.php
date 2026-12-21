@extends('layouts.app')

@section('content')
@php($manages = $commitment->managedBy(auth()->user()))
<div class="card" style="margin-bottom:16px;">
    <div class="page-head">
        <div>
            <h2>{{ $commitment->code }} · {{ $commitment->title }}</h2>
            <p>@include('commitments.pill', ['status' => $commitment->status]) @if($commitment->isOverdue())<span class="pill pill-danger">Vencido</span>@endif {{ $commitment->department }} · {{ $commitment->unit }}</p>
        </div>
        <a class="btn btn-secondary" href="{{ route('commitments.index') }}" style="width:auto;">Todos los compromisos</a>
    </div>
    <p><strong>Responsable o seguimiento:</strong> {{ $commitment->responsible ?? '—' }}</p>
    <p style="white-space:pre-line;"><strong>Fecha o condición:</strong> {{ $commitment->due_text ?? '—' }}</p>
    <p><strong>Fecha límite:</strong> {{ $commitment->due_on?->format('d/m/Y') ?? 'Sin definir' }} · <strong>Asignado a:</strong> {{ $commitment->assignee?->name ?? 'Nadie' }}@if($commitment->closed_on) · <strong>Cerrado:</strong> {{ $commitment->closed_on->format('d/m/Y') }}@endif</p>
</div>

<div class="card" style="margin-bottom:16px;">
    <h3 class="section-title"><i class="bi bi-clock-history"></i> Avances</h3>
    @if($commitment->updatableBy(auth()->user()))
        <form method="POST" action="{{ route('commitments.update', $commitment) }}" class="panel-soft" style="margin-bottom:16px;">
            @csrf @method('PATCH')
            <div class="form-grid">
                <div style="grid-column:1 / -1;"><label for="note">Avance</label><textarea id="note" name="note" rows="2" maxlength="2000" placeholder="Qué se hizo o qué falta">{{ old('note') }}</textarea></div>
                <div>
                    <label for="status">Semáforo</label>
                    <select id="status" name="status">
                        @foreach(['Rojo' => 'Rojo: atraso o urgencia', 'Amarillo' => 'Amarillo: en proceso', 'Verde' => 'Verde: completado'] as $o => $label)<option value="{{ $o }}" @selected(old('status', $commitment->status) === $o)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                @if($manages)
                    <div><label for="due_on">Fecha límite</label><input type="date" id="due_on" name="due_on" value="{{ old('due_on', $commitment->due_on?->toDateString()) }}"></div>
                    <div>
                        <label for="assigned_to">Asignado a</label>
                        <select id="assigned_to" name="assigned_to">
                            <option value="">Nadie</option>
                            @foreach($users as $u)<option value="{{ $u->id }}" @selected((int) old('assigned_to', $commitment->assigned_to) === $u->id)>{{ $u->name }}</option>@endforeach
                        </select>
                        <small class="text-muted">Quien esté asignado puede ver este compromiso y registrar avances.</small>
                    </div>
                @endif
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Guardar</button></div>
        </form>
    @endif
    @forelse($commitment->notes as $n)
        <div style="padding:8px 0; border-bottom:1px solid #e5e7eb;">
            <strong>{{ $n->created_at->format('d/m/Y H:i') }}</strong> @include('commitments.pill', ['status' => $n->status]) <small class="text-muted">{{ $n->user?->name }}</small>
            <div style="white-space:pre-line;">{{ $n->note }}</div>
        </div>
    @empty
        <p>Sin avances capturados en el sistema.</p>
    @endforelse
</div>

<div class="card">
    <h3 class="section-title"><i class="bi bi-file-text"></i> En la minuta</h3>
    @foreach(['Notas de la semana' => $commitment->week_notes, 'Descripción y avances' => $commitment->description, 'Fecha previa' => $commitment->previous_due, 'Referencias' => $commitment->evidence] as $label => $text)
        @if($text)<p style="white-space:pre-line; overflow-wrap:anywhere;"><strong>{{ $label }}:</strong> {{ $text }}</p>@endif
    @endforeach
</div>
@endsection
