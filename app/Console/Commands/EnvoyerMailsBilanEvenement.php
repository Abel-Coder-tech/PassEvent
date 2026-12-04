<?php

namespace App\Console\Commands;

use App\Mail\BilanEvenement;
use App\Models\Evenement;
use App\Services\RecapVentes;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

// Après l'événement : félicite l'organisateur et lui envoie son bilan.
class EnvoyerMailsBilanEvenement extends Command
{
    protected $signature = 'mails:bilan-evenement';

    protected $description = 'Envoie le mail « félicitations + bilan » après chaque événement terminé';

    public function handle(): int
    {
        $envoyes = 0;

        Evenement::where('statut', 'terminé')
            ->where(fn ($q) => $q->whereNull('interne')->orWhere('interne', false))
            ->whereNull('mail_bilan_envoye_le')
            ->with(['dates', 'user'])
            ->each(function (Evenement $evenement) use (&$envoyes) {
                $fin = $evenement->finVente();

                // Terminé depuis moins de 3 jours : les anciens événements ne sont pas relancés
                if (! $fin || $fin->isFuture() || $fin->lt(now()->subDays(3))) {
                    return;
                }

                $organisateur = $evenement->user;
                if (! $organisateur?->email) {
                    return;
                }

                try {
                    Mail::to($organisateur->email)->send(new BilanEvenement($evenement, RecapVentes::pour($evenement)));
                    $evenement->forceFill(['mail_bilan_envoye_le' => now()])->saveQuietly();
                    $envoyes++;
                } catch (Throwable $e) {
                    Log::warning('Mail bilan événement non envoyé', ['evenement' => $evenement->id, 'erreur' => $e->getMessage()]);
                }
            });

        $this->info("{$envoyes} mail(s) de bilan envoyé(s).");

        return self::SUCCESS;
    }
}
