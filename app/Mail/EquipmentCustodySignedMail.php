<?php

namespace App\Mail;

use App\Models\EquipmentCustody;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Aviso a Sistemas: el responsable firmó el resguardo; lleva adjunto el formato firmado. */
class EquipmentCustodySignedMail extends Mailable
{
    public function __construct(public EquipmentCustody $equipmentCustody)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Resguardo No. '.$this->equipmentCustody->folio().' firmado por '.$this->equipmentCustody->responsible);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.equipment-custodies.signed');
    }

    public function attachments(): array
    {
        return [
            Attachment::fromStorageDisk('local', $this->equipmentCustody->signed_document_path)
                ->as('resguardo-'.$this->equipmentCustody->folio().'-firmado.html')
                ->withMime('text/html'),
        ];
    }
}
