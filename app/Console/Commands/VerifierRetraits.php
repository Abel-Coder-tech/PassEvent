<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\CommissionAcheteur;
use Illuminate\Console\Command;

/**
 * Lecture seule. Entre le 17/12/2026 et la correction du solde retirable, des
 * commissions dues par l'organisateur n'étaient pas déduites (anciens
 * événements, ventes en espèces). Cette commande recalcule ce qui était
 * vraiment retirable et signale les retraits qui le dépassent.
 */
class VerifierRetraits extends Command
{
    protected $signature = 'retraits:verifier
        {--tous : Affiche tous les organisateurs ayant un retrait, pas seulement les anomalies}';

    protected $description = 'Signale les retraits supérieurs au solde réellement dû (lecture seule)';

    public function handle(): int
    {
        $lignes = [];
        $tropVerse = 0.0;
        $aBloquer = 0.0;

        $ids = Withdrawal::whereIn('status', ['en_attente', 'en_cours', 'payé'])->distinct()->pluck('user_id');

        foreach (User::withTrashed()->whereIn('id', $ids)->orderBy('id')->cursor() as $user) {
            $du = $this->montantDu($user);
            $payes = (float) Withdrawal::where('user_id', $user->id)->where('status', 'payé')->sum('montant');
            $enCours = (float) Withdrawal::where('user_id', $user->id)->whereIn('status', ['en_attente', 'en_cours'])->sum('montant');

            $trop = round(max(0, $payes - $du), 2);
            // Part des demandes ouvertes que le solde réel ne couvre pas
            $excedent = round(min($enCours, max(0, $payes + $enCours - $du)), 2);
            $tropVerse += $trop;
            $aBloquer += $excedent;

            if ($trop >= 1 || $excedent >= 1 || $this->option('tous')) {
                $lignes[] = [$user->id, ...array_map($this->f(...), [$du, $payes, $enCours, $trop, $excedent])];
            }
        }

        if ($lignes !== []) {
            $this->table(['Organisateur', 'Dû au total', 'Déjà payé', 'Demandes ouvertes', 'Trop versé', 'Demandes non couvertes'], $lignes);
        }
        $this->info($ids->count().' organisateur(s) vérifié(s). Trop versé : '.$this->f($tropVerse)
            .' F. Demandes ouvertes non couvertes : '.$this->f($aBloquer).' F. Aucune donnée modifiée.');

        return self::SUCCESS;
    }

    // Mobile Money encaissé moins tout ce que l'organisateur doit, avant retraits.
    private function montantDu(User $user): float
    {
        $stats = $user->statsFinancieres();
        $evenements = $user->evenements()->with('user')->get();

        $commission = CommissionAcheteur::surCollectionOrganisateur(
            Ticket::whereIn('evenement_id', $evenements->pluck('id'))
                ->where('statut_paiement', 'payé')
                ->whereNull('lot_physique_id')
                ->with('evenement.user')
                ->get()
        );
        // Absent de la version du 21/12/2026, où cette règle n'existait pas
        if (method_exists(CommissionAcheteur::class, 'conserveeSurRembourses')) {
            $commission += CommissionAcheteur::conserveeSurRembourses($evenements)->sum();
        }

        return max(0, $stats['mobileRecettes'] - $commission - $stats['commissionAffiliation']
            - ($stats['commissionPhysiqueAjustee'] ?? 0));
    }

    private function f(float $montant): string
    {
        return number_format($montant, 0, ',', ' ');
    }
}
