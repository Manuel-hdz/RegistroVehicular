{{-- Aviso a quien captura pre-nóminas: aparece en todas las pantallas hasta que la envía. --}}
@foreach(\App\Support\PresheetDeadline::pendingFor(auth()->user()) as $item)
    <div class="alert {{ $item['late'] ? 'alert-danger' : 'alert-warning' }}" role="alert" style="display:flex; justify-content:space-between; align-items:center; gap:8px 16px; flex-wrap:wrap;">
        <span><i class="bi bi-alarm"></i> <strong>{{ $item['late'] ? 'Venció' : 'Falta enviar' }} la pre-nómina de {{ $item['unit']->name }}</strong>, semana del {{ $item['start']->format('d/m/Y') }}. {{ $item['late'] ? 'Debía enviarse' : 'Envíala' }} antes del {{ $item['deadline']->format('d/m/Y H:i') }}.</span>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('presheets.edit', [$item['unit'], $item['start']->toDateString()]) }}">Capturar y enviar</a>
    </div>
@endforeach
