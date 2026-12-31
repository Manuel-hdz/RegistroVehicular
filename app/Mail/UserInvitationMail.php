<?php

namespace App\Mail;

use App\Models\UserInvitation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Invitación a registrarse o, ya revisada la solicitud, aviso de la resolución. */
class UserInvitationMail extends Mailable
{
    public function __construct(public UserInvitation $invitation) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: match ($this->invitation->status) {
            UserInvitation::ACCEPTED => 'Tu cuenta del Sistema de Administración Integral está lista',
            UserInvitation::REJECTED => 'Tu solicitud de cuenta no fue aceptada',
            default => 'Invitación para registrarte en el Sistema de Administración Integral',
        });
    }

    public function content(): Content
    {
        return new Content(view: 'emails.user-invitation');
    }
}
