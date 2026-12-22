<?php

namespace App\Console\Commands;

use App\Mail\RappelProfilIncomplet;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

// Relance les organisateurs inscrits depuis au moins 10 min qui n'ont pas
// soumis leurs pièces. Un seul rappel automatique par compte.
class EnvoyerRappelsProfilIncomplet extends Command
{
    protected $signature = 'mails:rappel-profil-incomplet';

    protected $description = 'Envoie le rappel « profil incomplet » 10 min après l\'inscription';

    public function handle(): int
    {
        $envoyes = 0;

        User::where('role', 'admin')
            ->where('statut', 'incomplet')
            ->whereNull('rappel_profil_envoye_le')
            ->where('created_at', '<=', now()->subMinutes(10))
            // Fenêtre de 48 h : les comptes plus anciens ne sont pas relancés en masse
            ->where('created_at', '>=', now()->subHours(48))
            ->whereNotNull('email')
            ->each(function (User $user) use (&$envoyes) {
                try {
                    Mail::to($user->email)->send(new RappelProfilIncomplet($user));
                    $user->forceFill([
                        'rappel_profil_envoye_le' => now(),
                        'premier_rappel_envoye_le' => $user->premier_rappel_envoye_le ?? now(),
                    ])->save();
                    $envoyes++;
                } catch (Throwable $e) {
                    Log::warning('Rappel profil incomplet non envoyé', ['user' => $user->id, 'erreur' => $e->getMessage()]);
                }
            });

        $this->info("{$envoyes} rappel(s) envoyé(s).");

        return self::SUCCESS;
    }
}
