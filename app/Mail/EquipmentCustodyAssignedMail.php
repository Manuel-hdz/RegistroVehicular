<?php

namespace App\Mail;

use App\Models\EquipmentCustody;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EquipmentCustodyAssignedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public EquipmentCustody $equipmentCustody)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Resguardo de equipo No. '.$this->equipmentCustody->folio().' - firma pendiente',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.equipment-custodies.assigned',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
