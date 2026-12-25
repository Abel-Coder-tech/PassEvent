<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Services\ReconciliationService;
use Illuminate\Console\Command;

/**
 * Corrige l'adresse email d'un acheteur sur ses billets (par ex. une adresse
 * avec accent que le serveur d'envoi refuse), puis lui renvoie ses billets payés.
 *
 * php artisan tickets:corriger-email "ancien@exemple.com" "nouveau@exemple.com" --dry-run
 */
class CorrigerEmailTickets extends Command
{
    protected $signature = 'tickets:corriger-email
        {ancien : Adresse actuelle, telle qu\'enregistrée sur les billets}
        {nouveau : Adresse corrigée}
        {--evenement= : Limiter à un événement (id)}
        {--dry-run : Afficher les billets concernés sans rien modifier}';

    protected $description = 'Corrige l\'email d\'un acheteur sur ses billets puis les lui renvoie';

    public function handle(ReconciliationService $reconciliation): int
    {
        $ancien = (string) $this->argument('ancien');
        $nouveau = trim((string) $this->argument('nouveau'));

        if (filter_var($nouveau, FILTER_VALIDATE_EMAIL) === false) {
            $this->error("La nouvelle adresse « {$nouveau} » n'est pas valide (pas d'accent ni d'espace).");

            return self::FAILURE;
        }

        $tickets = Ticket::where('email_acheteur', $ancien)
            ->when($this->option('evenement'), fn ($q, $id) => $q->where('evenement_id', $id))
            ->with('evenement')
            ->orderBy('id')
            ->get();

        if ($tickets->isEmpty()) {
            $this->warn("Aucun billet trouvé pour « {$ancien} ».");

            return self::FAILURE;
        }

        $this->table(
            ['Id', 'Code', 'Événement', 'Statut', 'Email envoyé'],
            $tickets->map(fn (Ticket $t) => [
                $t->id,
                $t->code_unique ?? '—',
                $t->evenement?->titre ?? '—',
                $t->statut_paiement,
                $t->email_envoye_at ? 'oui' : 'non',
            ])->all()
        );

        if ($this->option('dry-run')) {
            $this->info("{$tickets->count()} billet(s) seraient corrigés vers « {$nouveau} ». Rien n'a été modifié.");

            return self::SUCCESS;
        }

        Ticket::whereIn('id', $tickets->pluck('id'))->update([
            'email_acheteur' => $nouveau,
            'email_tentatives' => 0,
            'email_derniere_erreur' => null,
        ]);
        $this->info("{$tickets->count()} billet(s) corrigé(s) vers « {$nouveau} ».");

        $envoyes = 0;
        foreach ($tickets as $ticket) {
            $resultat = $reconciliation->renvoyerEmail($ticket->fresh());
            $resultat['success'] ? $envoyes++ : $this->warn("Billet {$ticket->id} : {$resultat['message']}");
        }

        $this->info("{$envoyes} billet(s) renvoyé(s) à « {$nouveau} ».");

        return self::SUCCESS;
    }
}
