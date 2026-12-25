<?php

namespace App\Services;

use App\Mail\AlerteApiFedapay;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Prévient l'équipe quand l'API FedaPay tombe, puis quand elle est rétablie.
 *
 * Alimentée par le rapprochement (toutes les 5 minutes). Les pannes FedaPay
 * sont souvent intermittentes : on raisonne donc sur les derniers contrôles
 * et non sur des échecs consécutifs.
 */
class SurveillanceFedapay
{
    private const CLE = 'surveillance-fedapay';

    // 6 contrôles, soit 30 minutes.
    private const FENETRE = 6;

    // Un échec isolé ne déclenche rien.
    private const SEUIL_ECHECS = 2;

    public function enregistrer(bool $disponible, ?string $erreur = null): void
    {
        try {
            $etat = Cache::get(self::CLE) ?? ['controles' => [], 'panne_depuis' => null];

            $etat['controles'][] = ['ok' => $disponible, 'date' => now()->toIso8601String()];
            $etat['controles'] = array_slice($etat['controles'], -self::FENETRE);

            $echecs = array_values(array_filter($etat['controles'], fn (array $controle) => ! $controle['ok']));

            if ($etat['panne_depuis'] === null && count($echecs) >= self::SEUIL_ECHECS) {
                if ($this->envoyer(new AlerteApiFedapay(false, $echecs[0]['date'], $erreur))) {
                    $etat['panne_depuis'] = $echecs[0]['date'];
                }
            } elseif ($etat['panne_depuis'] !== null && $echecs === []) {
                if ($this->envoyer(new AlerteApiFedapay(true, $etat['panne_depuis']))) {
                    $etat['panne_depuis'] = null;
                }
            }

            Cache::forever(self::CLE, $etat);
        } catch (Throwable $exception) {
            // La surveillance ne doit jamais bloquer le rapprochement des paiements.
            Log::error('Surveillance FedaPay impossible', ['message' => $exception->getMessage()]);
        }
    }

    // Envoi direct (tâche planifiée, aucun client n'attend). En cas d'échec,
    // l'état ne change pas : l'envoi est retenté au contrôle suivant.
    private function envoyer(AlerteApiFedapay $mail): bool
    {
        $destinataire = config('services.payment_monitoring.alert_email');

        if (! is_string($destinataire) || trim($destinataire) === '') {
            Log::error('Aucun destinataire configuré pour les alertes FedaPay');

            return false;
        }

        try {
            Mail::mailer('support')->to($destinataire)->send($mail);

            return true;
        } catch (Throwable $exception) {
            Log::error('Alerte FedaPay non envoyée', ['message' => $exception->getMessage()]);

            return false;
        }
    }
}
