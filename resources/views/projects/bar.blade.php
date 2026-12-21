<div style="display:flex; align-items:center; gap:8px; min-width:140px;">
    <progress max="100" value="{{ $percent ?? 0 }}" aria-label="Avance de {{ $label }}" style="flex:1; height:14px; accent-color:var(--green);"></progress>
    <strong style="min-width:48px; text-align:right;">{{ $percent === null ? '—' : $percent.'%' }}</strong>
</div>
