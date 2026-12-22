<?php

namespace App\Console\Commands;

use App\Models\Log;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Throwable;

/**
 * Contrôle des rappels « profil incomplet » : quels comptes ont été relancés,
 * par quoi (tâche automatique ou superadmin) et lesquels restent en attente.
 * Aucun mail n'est envoyé et aucune donnée n'est modifiée.
 */
class VerifierRappelsProfilIncomplet extends Command
{
    protected $signature = 'mails:verifier-rappels-profil-incomplet
                            {--attente : Afficher aussi les comptes éligibles non encore relancés}
                            {--jours= : Limiter aux N derniers jours}
                            {--limit=100 : Nombre maximum de lignes par tableau}';

    protected $description = 'Liste les rappels « profil incomplet » envoyés et leur origine';

    public function handle(): int
    {
        $limit = max(1, min(500, (int) $this->option('limit')));
        $jours = (int) $this->option('jours');
        $depuis = $jours > 0 ? now()->subDays($jours) : null;

        // Le relance manuelle du superadmin est tracée dans le journal ; la
        // tâche planifiée ne l'est pas. Cela permet de distinguer les deux.
        $manuels = Log::query()
            ->where('type_operation', 'rappel_profil_incomplet')
            ->get()
            ->pluck('details')
            ->filter(fn ($details) => is_array($details) && isset($details['user_id']))
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->flip();

        $base = User::query()->whereNotNull('rappel_profil_envoye_le');
        $total = (clone $base)->count();
        $totalManuels = (clone $base)->whereIn('id', $manuels->keys()->all())->count();

        $envoyes = (clone $base)
            ->when($depuis, fn ($q) => $q->where('rappel_profil_envoye_le', '>=', $depuis->toDateTimeString()))
            ->orderByDesc('rappel_profil_envoye_le')
            ->limit($limit)
            ->get();

        $this->info(sprintf(
            'Rappels envoyés : %d (automatiques : %d · manuels : %d)',
            $total,
            $total - $totalManuels,
            $totalManuels
        ));
        if ($depuis) {
            $this->comment('Fenêtre : depuis le '.$depuis->format('d/m/Y H:i'));
        }

        if ($envoyes->isEmpty()) {
            $this->warn('Aucun rappel envoyé sur cette période.');
        } else {
            $this->table(
                ['ID', 'Organisateur', 'Email', 'Inscrit le', '1er rappel', 'Dernier envoi', 'Délai', 'Origine', 'Statut'],
                $envoyes->map(function (User $user) use ($manuels) {
                    $cree = $this->date($user->created_at);
                    $envoye = $this->date($user->rappel_profil_envoye_le);
                    $premier = $this->date($user->premier_rappel_envoye_le);
                    $minutes = $cree && $premier ? $cree->diffInMinutes($premier) : null;

                    return [
                        $user->id,
                        $user->nom,
                        $user->email,
                        $cree?->format('d/m/Y H:i') ?? '—',
                        $premier?->format('d/m/Y H:i') ?? '—',
                        $envoye?->format('d/m/Y H:i') ?? '—',
                        $minutes === null ? '—' : ($minutes < 60 ? $minutes.' min' : round($minutes / 60, 1).' h'),
                        $manuels->has($user->id) ? 'Manuel' : 'Automatique',
                        $user->statut,
                    ];
                })->all()
            );

            if ($total > $envoyes->count()) {
                $this->comment(sprintf('%d envoi(s) supplémentaire(s) non affichés (--limit).', $total - $envoyes->count()));
            }
        }

        if ($this->option('attente')) {
            $this->newLine();

            $enAttente = User::query()
                ->where('role', 'admin')
                ->where('statut', 'incomplet')
                ->whereNull('rappel_profil_envoye_le')
                ->whereNotNull('email');
            $nbAttente = (clone $enAttente)->count();

            $lignes = (clone $enAttente)
                ->when($depuis, fn ($q) => $q->where('created_at', '>=', $depuis->toDateTimeString()))
                ->orderBy('created_at')
                ->limit($limit)
                ->get()
                ->map(function (User $user) {
                    $cree = $this->date($user->created_at);
                    $eligible = $cree && $cree->lessThanOrEqualTo(now()->subMinutes(10));

                    return [
                        $user->id,
                        $user->nom,
                        $user->email,
                        $cree?->format('d/m/Y H:i') ?? '—',
                        $eligible ? 'Oui' : 'Non (moins de 10 min)',
                    ];
                })->all();

            $this->info("Comptes incomplets jamais relancés : {$nbAttente}");
            $this->table(['ID', 'Organisateur', 'Email', 'Inscrit le', 'Éligible'], $lignes);
        }

        return self::SUCCESS;
    }

    private function date(mixed $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        try {
            return $value instanceof Carbon ? $value : Carbon::parse((string) $value);
        } catch (Throwable) {
            return null;
        }
    }
}
