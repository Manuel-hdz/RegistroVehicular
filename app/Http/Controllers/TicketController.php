<?php

namespace App\Http\Controllers;

use App\Models\ItService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Tickets de soporte de cualquier usuario. Sistemas los atiende como servicios (ItServiceController). */
class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $mine = ItService::where('requester_id', $request->user()->id);

        return view('tickets.index', [
            'tickets' => (clone $mine)->orderByDesc('requester_unread')->orderByDesc('id')->paginate(20),
            'lastCenter' => (clone $mine)->latest('id')->value('cost_center'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(ItService::TICKET_CATEGORIES))],
            'cost_center' => ['required', Rule::in(ItService::TICKET_CENTERS)],
            'asset' => ['nullable', 'string', 'max:120'],
            'request' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ], ['attachment.mimes' => 'Solo se adjuntan fotos o PDF.'], ['category' => 'qué necesitas', 'cost_center' => 'unidad', 'asset' => 'equipo', 'request' => 'problema', 'description' => 'detalles', 'attachment' => 'archivo']);
        unset($data['attachment']);

        $file = $request->file('attachment');
        $ticket = ItService::create($data + [
            'reported_on' => today(),
            'modality' => ItService::defaultModality($data['category']),
            'status' => 'Pendiente',
            'urgent' => $request->boolean('urgent'),
            'user_id' => $request->user()->id,
            'requester_id' => $request->user()->id,
            'attachment_path' => $file?->store('tickets', 'local'),
            'attachment_name' => $file ? mb_substr($file->getClientOriginalName(), 0, 150) : null,
            'it_unread' => true,
        ]);

        return redirect()->route('tickets.show', $ticket)->with('status', 'Ticket '.$ticket->folio.' enviado a Sistemas. Aquí verás su respuesta.');
    }

    public function show(Request $request, ItService $ticket): View
    {
        $this->authorizeRequester($request, $ticket);
        // Un superadministrador en "ver como" no debe borrarle el aviso al usuario.
        if ($ticket->requester_unread && ! $request->attributes->get('preview_user')) {
            ItService::whereKey($ticket->id)->toBase()->update(['requester_unread' => false]);
        }

        return view('tickets.show', ['ticket' => $ticket->load('progressNotes.user:id,name')]);
    }

    /** Comentario del solicitante; si el ticket ya estaba resuelto, lo reabre. */
    public function comment(Request $request, ItService $ticket): RedirectResponse
    {
        $this->authorizeRequester($request, $ticket);
        $data = $request->validate(['note' => ['required', 'string', 'max:5000']], [], ['note' => 'comentario']);

        $reopened = DB::transaction(function () use ($request, $ticket, $data) {
            $ticket = ItService::lockForUpdate()->findOrFail($ticket->id);
            $reopened = $ticket->isClosed();
            $status = $reopened ? 'Pendiente' : $ticket->status;
            $ticket->progressNotes()->create(['noted_on' => today(), 'note' => $data['note'], 'status' => $status, 'user_id' => $request->user()->id]);
            $ticket->update(['status' => $status, 'closed_on' => null, 'it_unread' => true]);

            return $reopened;
        });

        return back()->with('status', $reopened ? 'Ticket reabierto: Sistemas lo revisará de nuevo.' : 'Comentario enviado a Sistemas.');
    }

    public function attachment(Request $request, ItService $ticket)
    {
        $user = $request->user();
        abort_unless($ticket->requester_id === $user->id || ($user->isSystemsUser() && $user->canAccessSection('configuracion')), 403);
        abort_unless($ticket->attachment_path && Storage::disk('local')->exists($ticket->attachment_path), 404);

        return Storage::disk('local')->response($ticket->attachment_path, $ticket->attachment_name);
    }

    private function authorizeRequester(Request $request, ItService $ticket): void
    {
        abort_unless($ticket->requester_id === $request->user()->id, 403, 'Este ticket es de otra persona.');
    }
}
