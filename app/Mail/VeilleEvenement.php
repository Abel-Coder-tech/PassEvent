<?php

namespace App\Mail;

use App\Models\Evenement;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// J-1 : bonne chance + ventes à ce jour + rappel des agents
class VeilleEvenement extends Mailable
{
    use SerializesModels;

    public function __construct(public Evenement $evenement, public array $recap, public bool $sansAgent)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "J-1 : tout est prêt pour {$this->evenement->titre} ? — PaxEvent",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.veille-evenement');
    }
}
