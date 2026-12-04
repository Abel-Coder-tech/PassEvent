<?php

namespace App\Mail;

use App\Models\Affiliate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BienvenueAffilie extends Mailable
{
    use SerializesModels;

    public function __construct(public Affiliate $affiliate)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Bienvenue dans le programme d\'affiliation 🎉 — PaxEvent',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.bienvenue-affilie',
        );
    }
}
