<?php

namespace App\Services;

use App\Models\Evenement;
use App\Models\Ticket;
use Illuminate\Support\Collection;

/**
 * Commission PaxEvent sur les e-tickets.
 *
 * Deux régimes coexistent :
 *  - ancien régime : commission à la charge de l'organisateur, au taux
 *    historique de l'événement (5 % par défaut) ;
 *  - régime actuel : 4 %, répartis selon le choix fait par l'organisateur pour
 *    son événement (tout à sa charge, partagés, ou tout à l'acheteur).
 *
 * La part de l'acheteur s'ajoute au prix affiché ; celle de l'organisateur est
 * déduite de ses recettes. Sur les ventes en espèces, toute la commission
 * reste à la charge de l'organisateur, quel que soit son choix.
 */
class CommissionAcheteur
{
    public const PAYEUR_ACHETEUR = 'acheteur';

    public const PAYEUR_ORGANISATEUR = 'organisateur';

    public const PAYEUR_PARTAGE = 'partage';

    private const ESPECES = ['cash', 'especes'];

    public static function taux(): float
    {
        return (float) config('commission.eticket_acheteur', 4.0);
    }

    /** Part de l'acheteur proposée par défaut pour un partage (moitié-moitié). */
    public static function partPartageParDefaut(): float
    {
        return round(self::taux() / 2, 2);
    }

    /** Montant de la commission entière (4 %). */
    public static function sur(float $montant): float
    {
        return self::pourcentage($montant, self::taux());
    }

    /** Total payé par l'acheteur quand toute la commission est à sa charge. */
    public static function total(float $montant): float
    {
        return round($montant + self::sur($montant), 2);
    }

    private static function pourcentage(float $montant, float $taux): float
    {
        return $montant <= 0 ? 0.0 : round($montant * $taux / 100, 2);
    }

    /** Points de % payés par l'acheteur pour cet événement (hors espèces). */
    public static function partAcheteur(?Evenement $evenement): float
    {
        if (! $evenement || ! $evenement->commissionNouvelleRegle()) {
            return 0.0;
        }

        // NULL : événement antérieur au choix, 4 % à la charge de l'acheteur.
        $part = $evenement->commission_part_acheteur;

        return $part === null ? self::taux() : max(0.0, min(self::taux(), (float) $part));
    }

    /** Points de % à la charge de l'organisateur pour cet événement (hors espèces). */
    public static function partOrganisateur(?Evenement $evenement): float
    {
        if (! $evenement) {
            return 0.0;
        }

        return $evenement->commissionNouvelleRegle()
            ? round(self::taux() - self::partAcheteur($evenement), 2)
            : $evenement->commissionEffective();
    }

    /** Qui paie la commission : organisateur, partage ou acheteur. */
    public static function payeur(Evenement $evenement): string
    {
        $part = self::partAcheteur($evenement);

        return match (true) {
            $part <= 0 => self::PAYEUR_ORGANISATEUR,
            $part >= self::taux() => self::PAYEUR_ACHETEUR,
            default => self::PAYEUR_PARTAGE,
        };
    }

    /** Billet e-ticket payant éligible à une commission (hors physique/gratuit). */
    private static function estEligible(Ticket $ticket): bool
    {
        if ((float) $ticket->montant <= 0) {
            return false;
        }

        if ($ticket->lot_physique_id !== null || $ticket->source === 'physique') {
            return false;
        }

        return true;
    }

    /**
     * Prix sur lequel se calcule la commission : celui du billet avant
     * cashback. La remise vient de l'affilié, elle ne réduit pas la part de
     * PaxEvent. (Un code promo, lui, fixe un nouveau prix du billet.)
     * Les billets achetés avant cette règle (taux d'affiliation non figé)
     * gardent leur calcul : ni montant attendu ni solde ne changent.
     */
    private static function base(Ticket $ticket): float
    {
        return (float) $ticket->montant
            + ($ticket->affiliation_pourcentage !== null ? (float) $ticket->cashback_montant : 0.0);
    }

    private static function estEspeces(Ticket $ticket): bool
    {
        return in_array($ticket->methode_paiement, self::ESPECES, true);
    }

    /** Commission payée par l'acheteur en plus du prix de ce billet. */
    public static function surAcheteur(Ticket $ticket): float
    {
        if (! self::estEligible($ticket) || self::estEspeces($ticket)) {
            return 0.0;
        }

        return self::pourcentage(self::base($ticket), self::partAcheteur($ticket->evenement));
    }

    /** Commission due par l'organisateur sur ce billet. */
    public static function surOrganisateur(Ticket $ticket): float
    {
        if (! self::estEligible($ticket)) {
            return 0.0;
        }

        $montant = self::base($ticket);
        $evenement = $ticket->evenement;

        if ($evenement && ! $evenement->commissionNouvelleRegle()) {
            return self::pourcentage($montant, $evenement->commissionEffective());
        }

        // Par différence : les deux parts font toujours exactement 4 %.
        return round(self::sur($montant) - self::surAcheteur($ticket), 2);
    }

    /** L'acheteur paie-t-il tout ou partie de la commission ? */
    public static function estSoumis(Ticket $ticket): bool
    {
        return self::surAcheteur($ticket) > 0;
    }

    /** L'organisateur supporte-t-il tout ou partie de la commission ? */
    public static function estPayeeParOrganisateur(Ticket $ticket): bool
    {
        return self::surOrganisateur($ticket) > 0;
    }

    public static function surEspeces(float $montant): float
    {
        return self::sur($montant);
    }

    /** Somme des commissions payées par l'acheteur. */
    public static function surCollection(Collection $tickets): float
    {
        return round($tickets->sum(fn (Ticket $t) => self::surAcheteur($t)), 2);
    }

    /** Somme des commissions dues par l'organisateur. */
    public static function surCollectionOrganisateur(Collection $tickets): float
    {
        return round($tickets->sum(fn (Ticket $t) => self::surOrganisateur($t)), 2);
    }

    /** Montant total à payer pour une commande (prix + part de l'acheteur). */
    public static function totalCollection(Collection $tickets): float
    {
        $billets = $tickets->filter(fn (Ticket $t) => self::estEligible($t));

        return round($billets->sum('montant') + self::surCollection($tickets), 2);
    }

    /**
     * Commission gardée par PaxEvent sur les billets remboursés : l'acheteur
     * récupère le prix du billet, l'organisateur perd sa part de commission.
     * Ne concerne que les événements où l'organisateur a fait ce choix ; les
     * événements antérieurs gardent leurs règles.
     *
     * @return Collection<int, float> montant par id d'événement
     */
    public static function conserveeSurRembourses(Collection $evenements, ?\DateTimeInterface $depuis = null): Collection
    {
        $concernes = $evenements->filter(fn (Evenement $e) => $e->commissionNouvelleRegle()
            && $e->commission_part_acheteur !== null
            && self::partOrganisateur($e) > 0)->keyBy('id');

        if ($concernes->isEmpty()) {
            return collect();
        }

        return Ticket::whereIn('evenement_id', $concernes->keys())
            ->where('statut_paiement', 'remboursé')
            ->when($depuis, fn ($q) => $q->where('created_at', '>=', $depuis))
            ->whereNull('lot_physique_id')
            ->where(fn ($q) => $q->whereNull('methode_paiement')->orWhereNotIn('methode_paiement', self::ESPECES))
            ->get(['evenement_id', 'montant', 'cashback_montant', 'affiliation_pourcentage', 'methode_paiement', 'source'])
            ->each(fn (Ticket $t) => $t->setRelation('evenement', $concernes[$t->evenement_id]))
            ->groupBy('evenement_id')
            ->map(fn (Collection $tickets) => self::surCollectionOrganisateur($tickets));
    }
}
