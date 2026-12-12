<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

/** Resumen semanal de pendientes de seguridad vencidos. */
class SafetyOverdueMail extends Mailable
{
    public function __construct(public Collection $findings, public Collection $actions)
    {
    }

    public function envelope(): Envelope
    {
        $total = $this->findings->count() + $this->actions->count();

        return new Envelope(subject: 'Seguridad: '.$total.($total === 1 ? ' pendiente vencido' : ' pendientes vencidos'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.safety.overdue', with: ['rows' => $this->findings->map(fn ($f) => [
            'folio' => $f->inspection->folio, 'url' => route('safety.inspections.show', $f->inspection), 'area' => $f->area, 'text' => $f->finding, 'responsible' => $f->responsible, 'due_on' => $f->due_on,
        ])->concat($this->actions->map(fn ($a) => [
            'folio' => $a->incident->folio, 'url' => route('safety.incidents.show', $a->incident), 'area' => $a->incident->area, 'text' => $a->action, 'responsible' => $a->responsible, 'due_on' => $a->due_on,
        ]))->sortBy('due_on')]);
    }
}
