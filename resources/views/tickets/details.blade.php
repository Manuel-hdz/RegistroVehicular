{{-- Lo que escribió el solicitante. Recibe: $ticket. --}}
<p style="margin:0 0 8px;">
    @if($ticket->urgent)<span class="pill pill-danger">Urgente</span>@endif
    {{ $ticket->reported_on->format('d/m/Y') }} · {{ $ticket->cost_center }} · {{ \App\Models\ItService::TICKET_CATEGORIES[$ticket->category] ?? $ticket->category }}@if($ticket->asset) · {{ $ticket->asset }}@endif
</p>
@if($ticket->description)<div style="white-space:pre-line; overflow-wrap:anywhere;">{{ $ticket->description }}</div>@endif
@if($ticket->attachment_path)<p style="margin:8px 0 0;"><a href="{{ route('tickets.attachment', $ticket) }}" target="_blank" rel="noopener"><i class="bi bi-paperclip"></i> {{ $ticket->attachment_name }}</a></p>@endif
