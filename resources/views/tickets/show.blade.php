@extends('layouts.app')

@section('content')
<div class="card" style="margin-bottom:16px;">
    <div class="page-head">
        <div><h2>{{ $ticket->folio }}: {{ $ticket->request }}</h2></div>
        <a class="btn btn-secondary" href="{{ route('tickets.index') }}">Mis tickets</a>
    </div>
    <p style="margin:0 0 8px;">@include('tickets.status', ['status' => $ticket->status]) @if($ticket->closed_on)<small class="text-muted">el {{ $ticket->closed_on->format('d/m/Y') }}</small>@endif</p>
    @include('tickets.details')
</div>

<div class="card">
    <h3 class="section-title"><i class="bi bi-clock-history"></i> Seguimiento</h3>
    @forelse($ticket->progressNotes as $n)
        <div style="padding:8px 0; border-bottom:1px solid #e5e7eb;">
            <strong>{{ $n->noted_on->format('d/m/Y') }}</strong> <span class="pill">{{ $n->status }}</span> <small class="text-muted">{{ $n->user?->name }}</small>
            <div style="white-space:pre-line; overflow-wrap:anywhere;">{{ $n->note }}</div>
        </div>
    @empty
        <p>Sistemas todavía no contesta.</p>
    @endforelse

    <form method="POST" action="{{ route('tickets.comment', $ticket) }}" class="panel-soft" style="margin-top:16px;">
        @csrf
        <label for="note">{{ $ticket->isClosed() ? '¿No quedó resuelto? Cuéntanos qué sigue fallando' : 'Agregar comentario' }}</label>
        <textarea id="note" name="note" rows="2" maxlength="5000" required>{{ old('note') }}</textarea>
        <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-send"></i> {{ $ticket->isClosed() ? 'Reabrir ticket' : 'Enviar' }}</button></div>
    </form>
</div>
@endsection
