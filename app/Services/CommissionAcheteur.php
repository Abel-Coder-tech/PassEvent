<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Support\Collection;

/**
 * Commission PaxEvent sur les e-tickets.
 *
 * Deux régimes coexistent :
 *  - événements créés avant la nouvelle règle : commission à la charge de
 *    l'organisateur, au taux historique de l'événement (5 % par défaut) ;
 *  - événements créés après : 4 % payés par l'ACHETEUR, sauf ventes manuelles
 *    en espèces où la commission reste à la charge de l'organisateur.
 *
 * La commission s'ajoute au prix affiché et ne réduit jamais les recettes
 * de l'organisateur dans le nouveau régime.
 */
class CommissionAcheteur
{
    public const PAYEUR_ACHETEUR = 'acheteur';

    public const PAYEUR_ORGANISATEUR = 'organisateur';

    public static function taux(): float
    {
        return (float) config('commission.eticket_acheteur', 4.0);
    }

    /** Montant de la commission au taux de la nouvelle règle. */
    public static function sur(float $montant): float
    {
        if ($montant <= 0) {
            return 0.0;
        }

        return round($montant * self::taux() / 100, 2);
    }

    /** Total à payer par l'acheteur (prix + commission). */
    public static function total(float $montant): float
    {
        return round($montant + self::sur($montant), 2);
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

    private static function estEspeces(Ticket $ticket): bool
    {
        return in_array($ticket->methode_paiement, ['cash', 'especes'], true);
    }

    private static function nouveauRegime(Ticket $ticket): bool
    {
        return (bool) ($ticket->evenement?->commissionNouvelleRegle() ?? false);
    }

    /** La commission est-elle payée par l'acheteur ? */
    public static function estSoumis(Ticket $ticket): bool
    {
        if (! self::estEligible($ticket) || self::estEspeces($ticket)) {
            return false;
        }

        return self::nouveauRegime($ticket);
    }

    /** La commission est-elle supportée par l'organisateur ? */
    public static function estPayeeParOrganisateur(Ticket $ticket): bool
    {
        return self::estEligible($ticket) && ! self::estSoumis($ticket);
    }

    /** Commission due par l'organisateur (ancien régime ou espèces). */
    public static function surOrganisateur(Ticket $ticket): float
    {
        if (! self::estPayeeParOrganisateur($ticket)) {
            return 0.0;
        }

        $taux = self::nouveauRegime($ticket)
            ? self::taux()                                  // espèces du nouveau régime
            : (float) ($ticket->evenement?->commissionEffective() ?? self::taux()); // ancien régime

        return round((float) $ticket->montant * $taux / 100, 2);
    }

    public static function surEspeces(float $montant): float
    {
        return self::sur($montant);
    }

    /** Somme des commissions acheteur d'une commande. */
    public static function surCollection(Collection $tickets): float
    {
        return round($tickets->filter(fn (Ticket $t) => self::estSoumis($t))
            ->sum(fn (Ticket $t) => self::sur((float) $t->montant)), 2);
    }

    /** Somme des commissions dues par l'organisateur. */
    public static function surCollectionOrganisateur(Collection $tickets): float
    {
        return round($tickets->sum(fn (Ticket $t) => self::surOrganisateur($t)), 2);
    }

    /** Montant total à payer pour une commande (prix + commissions acheteur). */
    public static function totalCollection(Collection $tickets): float
    {
        // Le total comprend le prix de tous les e-tickets payants ; seuls ceux
        // du nouveau régime non espèces ajoutent la commission à ce total.
        $billets = $tickets->filter(fn (Ticket $t) => self::estEligible($t));

        return round($billets->sum('montant') + self::surCollection($tickets), 2);
    }
}
