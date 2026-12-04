<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RappelProfilIncomplet extends Mailable
{
    use SerializesModels;

    public function __construct(public User $user)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Plus qu'une étape avant de lancer vos événements 🎉 — PaxEvent",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.rappel-profil-incomplet',
        );
    }
}
