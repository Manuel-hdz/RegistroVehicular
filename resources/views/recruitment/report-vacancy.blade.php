@if($first)
    <td style="white-space:nowrap;"><strong>{{ $vacancy->folio }}</strong><div class="text-soft">{{ $vacancy->requested_on->format('d/m/Y') }}{{ $vacancy->closed_on ? ' – '.$vacancy->closed_on->format('d/m/Y') : '' }}</div></td>
    <td>{{ $vacancy->unit->name }}<div class="text-soft">{{ $vacancy->position }}</div></td>
    <td>{{ $vacancy->hires_count }} de {{ $vacancy->positions }}<div class="text-soft">{{ $vacancy::STATUSES[$vacancy->status] }}</div></td>
@else
    <td colspan="3"></td>
@endif
