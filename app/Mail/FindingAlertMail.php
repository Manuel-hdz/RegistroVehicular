<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Aviso de un hallazgo recién registrado (App\Support\FindingAlert). */
class FindingAlertMail extends Mailable
{
    public function __construct(public string $title, public array $rows, public array $links) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.finding-alert');
    }
}
