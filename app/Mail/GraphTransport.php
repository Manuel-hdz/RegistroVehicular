<?php

namespace App\Mail;

use App\Services\MicrosoftDirectory;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/** Envía el mensaje MIME completo con Microsoft Graph desde el buzón del remitente (queda en sus Enviados). */
class GraphTransport extends AbstractTransport
{
    protected function doSend(SentMessage $message): void
    {
        $from = $message->getEnvelope()->getSender()->getAddress();

        Http::withToken(app(MicrosoftDirectory::class)->token())
            ->timeout(30)
            ->withBody(base64_encode($message->toString()), 'text/plain')
            ->post('https://graph.microsoft.com/v1.0/users/'.rawurlencode($from).'/sendMail')
            ->throw();
    }

    public function __toString(): string
    {
        return 'graph';
    }
}
