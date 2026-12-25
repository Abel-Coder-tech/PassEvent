<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AlerteApiFedapay extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public bool $retablie,
        public string $depuis,
        public ?string $erreur = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->retablie
                ? 'FedaPay répond de nouveau — PaxEvent'
                : 'FedaPay en panne : paiements perturbés — PaxEvent',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.alerte-api-fedapay');
    }
}
