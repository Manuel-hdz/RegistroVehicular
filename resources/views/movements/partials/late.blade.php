{{-- Marca de captura tardía: $m es el movimiento, $side = out | in. --}}
@if($late = $m->lateCapture($side))
    <span class="pill pill-warn" title="Capturada el {{ ($side === 'out' ? $m->out_recorded_at : $m->in_recorded_at)->format('Y-m-d H:i') }}"><i class="bi bi-clock-history"></i> Capturada {{ $late }} después</span>
@endif
