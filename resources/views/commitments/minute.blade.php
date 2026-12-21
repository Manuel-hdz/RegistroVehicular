@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div><h2>Minuta del {{ $minute->meeting_on->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}</h2></div>
        <a class="btn btn-secondary" href="{{ route('commitments.minutes') }}" style="width:auto;">Todas las minutas</a>
    </div>
    @foreach($minute->lines as $line)
        @if($line['h'])<h3 class="section-title">{{ $line['t'] }}</h3>@else<p style="white-space:pre-line; overflow-wrap:anywhere;">{{ $line['t'] }}</p>@endif
    @endforeach
    @if($commitments->isNotEmpty())
        <div class="table-responsive">
            <table class="table table-sm align-middle" style="width:100%">
                <thead><tr><th>Folio</th><th>Compromiso</th><th>Área y unidad</th><th>Semáforo hoy</th></tr></thead>
                <tbody>
                    @foreach($commitments as $c)
                        <tr><td><a href="{{ route('commitments.show', $c) }}">{{ $c->code }}</a></td><td>{{ $c->title }}</td><td>{{ $c->department }}<br><small class="text-muted">{{ $c->unit }}</small></td><td>@include('commitments.pill', ['status' => $c->status])</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
