{{-- Fecha compromiso de un pendiente; en rojo si ya venció. --}}
@if($date)<span class="pill {{ $date->lt(today()) ? 'pill-danger' : 'pill-info' }}">{{ $date->lt(today()) ? 'Venció ' : '' }}{{ $date->format('d/m/Y') }}</span>@else — @endif
