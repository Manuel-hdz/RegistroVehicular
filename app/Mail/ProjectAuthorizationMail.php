<?php

namespace App\Mail;

use App\Models\ProjectAuthorization;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

/** Solicitud de firma a quien autoriza o, ya resuelta, aviso al solicitante con el formato firmado. */
class ProjectAuthorizationMail extends Mailable
{
    public function __construct(public ProjectAuthorization $authorization) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Autorización '.$this->authorization->folio().' - '.($this->authorization->decision ?? 'firma pendiente'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.project-authorization');
    }

    public function attachments(): array
    {
        $a = $this->authorization;

        if ($a->signed_at) {
            return [Attachment::fromStorageDisk('local', $a->signed_document_path)->as('autorizacion-'.Str::slug($a->folio()).'-firmada.html')->withMime('text/html')];
        }

        return array_filter([
            Attachment::fromStorageDisk('local', $a->document_path)->as('formato-'.Str::slug($a->folio()).'.docx'),
            $a->justification_path ? Attachment::fromStorageDisk('local', $a->justification_path)->as($a->justificationName()) : null,
        ]);
    }
}
