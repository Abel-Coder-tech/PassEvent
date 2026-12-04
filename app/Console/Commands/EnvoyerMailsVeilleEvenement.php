<?php

namespace App\Console\Commands;

use App\Mail\VeilleEvenement;
use App\Models\Evenement;
use App\Services\RecapVentes;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

// J-1 : souhaite bonne chance à l'organisateur 24 h avant le début de son événement.
class EnvoyerMailsVeilleEvenement extends Command
{
    protected $signature = 'mails:veille-evenement';

    protected $description = 'Envoie le mail « bonne chance » 24 h avant chaque événement';

    public function handle(): int
    {
        $envoyes = 0;

        Evenement::where('statut', 'publié')
            ->where(fn ($q) => $q->whereNull('interne')->orWhere('interne', false))
            ->whereNull('mail_veille_envoye_le')
            ->with(['dates', 'user'])
            ->each(function (Evenement $evenement) use (&$envoyes) {
                $debut = $evenement->datesDebut()->first();

                // Début dans les prochaines 24 h uniquement
                if (! $debut || $debut->isPast() || $debut->gt(now()->addHours(24))) {
                    return;
                }

                $organisateur = $evenement->user;
                if (! $organisateur?->email || $organisateur->statut !== 'actif') {
                    return;
                }

                try {
                    Mail::to($organisateur->email)->send(new VeilleEvenement(
                        $evenement,
                        RecapVentes::pour($evenement),
                        ! $evenement->agents()->exists(),
                    ));
                    $evenement->forceFill(['mail_veille_envoye_le' => now()])->saveQuietly();
                    $envoyes++;
                } catch (Throwable $e) {
                    Log::warning('Mail veille événement non envoyé', ['evenement' => $evenement->id, 'erreur' => $e->getMessage()]);
                }
            });

        $this->info("{$envoyes} mail(s) de veille envoyé(s).");

        return self::SUCCESS;
    }
}
