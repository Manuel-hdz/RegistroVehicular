@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Panel de {{ $title }}</h2>
            <p>Indicadores de {{ ucfirst($month->locale('es')->isoFormat('MMMM YYYY')) }}. Los pendientes son al día de hoy.</p>
        </div>
    </div>

    @foreach($sections as [$sectionTitle, $icon, $tiles])
        <h3 class="section-title"><i class="bi {{ $icon }}"></i> {{ $sectionTitle }}</h3>
        <div class="stat-grid" style="margin-bottom:16px;">
            @foreach($tiles as $tile)
                {{-- Un pendiente con valor se resalta para que se atienda. --}}
                @php($alert = $tile['tone'] === 'warn' && is_numeric($tile['value']) && $tile['value'] > 0)
                @if($tile['route'])
                    <a class="stat-tile" href="{{ route($tile['route'], $tile['params']) }}" @if($alert) style="border-left:4px solid #d97706;" @endif>
                        <small>{{ $tile['label'] }}</small><strong>{{ $tile['value'] }}</strong>
                    </a>
                @else
                    <div class="stat-tile"><small>{{ $tile['label'] }}</small><strong>{{ $tile['value'] }}</strong></div>
                @endif
            @endforeach
        </div>
    @endforeach
</div>
@endsection
