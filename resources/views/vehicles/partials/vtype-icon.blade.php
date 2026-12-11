@props([
    'type' => null,
    'size' => 26,
    'class' => '',
])

@php
    $resolvedType = $type ?: 'auto';
    $iconSize = (int) $size;
    $iconFile = (\App\Models\Vehicle::ICON_TYPES[$resolvedType] ?? \App\Models\Vehicle::ICON_TYPES['auto'])[1].'-stroke-rounded.svg';
    $iconUrl = \App\Providers\AppServiceProvider::publicAsset('vendor/hugeicons/icons/' . $iconFile);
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
