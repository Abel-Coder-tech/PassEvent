<?php

namespace App\Mail;

use App\Models\Evenement;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// Après l'événement : félicitations + bilan complet
class BilanEvenement extends Mailable
{
    use SerializesModels;

    public function __construct(public Evenement $evenement, public array $recap)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Félicitations pour {$this->evenement->titre} 🎉 — PaxEvent",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.bilan-evenement');
    }
}
