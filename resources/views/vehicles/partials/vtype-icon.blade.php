@props([
    'type' => null,
    'size' => 26,
    'class' => '',
])

@php
    $resolvedType = $type ?: 'auto';
    $iconSize = (int) $size;
    $iconFile = match ($resolvedType) {
        'auto' => 'car-03-stroke-rounded.svg',
        'pickup' => 'pickup-01-stroke-rounded.svg',
        'furgoneta' => 'van-stroke-rounded.svg',
        'camion' => 'truck-stroke-rounded.svg',
        'transporte_personal' => 'bus-03-stroke-rounded.svg',
        'remolcable' => 'caravan-stroke-rounded.svg',
        'equipo_pesado' => 'tractor-stroke-rounded.svg',
        'trompo' => 'tanker-truck-stroke-rounded.svg',
        'volteo' => 'truck-stroke-rounded.svg',
        'grua' => 'tow-truck-stroke-rounded.svg',
        'barredora' => 'garbage-truck-stroke-rounded.svg',
        'cargador' => 'lift-truck-stroke-rounded.svg',
        'scoop' => 'mining-01-stroke-rounded.svg',
        'perforacion' => 'mining-02-stroke-rounded.svg',
        'robot' => 'crane-stroke-rounded.svg',
        'compresor' => 'engine-stroke-rounded.svg',
        'generador' => 'electric-plugs-stroke-rounded.svg',
        'planta' => 'factory-stroke-rounded.svg',
        'bomba' => 'water-pump-stroke-rounded.svg',
        'otro' => 'wrench-01-stroke-rounded.svg',
        default => 'car-03-stroke-rounded.svg',
    };
    $iconUrl = asset('public/vendor/hugeicons/icons/' . $iconFile);
@endphp

<span class="{{ $class }}" style="display:inline-flex; align-items:center; justify-content:center; line-height:1;">
    <span
        aria-hidden="true"
        style="
            display:block;
            width: {{ $iconSize }}px;
            height: {{ $iconSize }}px;
            background-color: currentColor;
            -webkit-mask: url('{{ $iconUrl }}') center / contain no-repeat;
            mask: url('{{ $iconUrl }}') center / contain no-repeat;
        "
    ></span>
</span>
