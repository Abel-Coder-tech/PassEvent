<?php

namespace App\Jobs;

use App\Mail\RappelProfilIncomplet;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;

// Envoyé 10 min après l'inscription : relance l'organisateur
// qui n'a pas encore soumis ses pièces justificatives.
class RappelProfilIncompletJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public int $userId)
    {
    }

    public function handle(): void
    {
        $user = User::find($this->userId);

        // Profil soumis entre-temps (ou compte supprimé) : pas de rappel
        if (!$user || $user->statut !== 'incomplet' || !$user->email) {
            return;
        }

        Mail::to($user->email)->send(new RappelProfilIncomplet($user));
    }
}
