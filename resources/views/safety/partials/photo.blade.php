{{-- Miniatura de la foto de una anomalía; $side = anomalia | correccion. --}}
@if($side === 'anomalia' ? $f?->photo_path : $f?->correction_photo_path)
    <a href="{{ route('safety.findings.photo', [$f, $side]) }}" target="_blank" rel="noopener" data-row-only style="display:inline-block; margin-top:6px;">
        <img src="{{ route('safety.findings.photo', [$f, $side]) }}" loading="lazy" alt="{{ $side === 'anomalia' ? 'Foto de la anomalía' : 'Foto de la corrección' }}" style="height:72px; max-width:120px; object-fit:cover; border-radius:8px;">
    </a>
@endif
