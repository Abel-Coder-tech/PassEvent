<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MarquerComptesGoogleOnly extends Command
{
    protected $signature = 'users:marquer-google-only
                            {users* : IDs ou adresses email des comptes créés via Google}
                            {--dry-run : Afficher ce qui serait fait sans modifier la base}
                            {--reset-password : Régénérer le mot de passe aléatoire des comptes marqués}';

    protected $description = 'Marque des comptes existants comme “Google only” pour leur permettre de gérer un numéro de retrait et de retirer sans mot de passe';

    protected function configure(): void
    {
        $this->setHelp(<<<'TXT'
Les comptes créés via Google avant l'ajout du champ `google_only` ont un mot de passe
aléatoire que l'utilisateur ne connaît pas. Ils ne peuvent donc ni ajouter un numéro de
retrait, ni demander un retrait. Cette commande corrige ces comptes.

Exemples :
  php artisan users:marquer-google-only 12 34
  php artisan users:marquer-google-only organisateur@exemple.com
  php artisan users:marquer-google-only 12 --dry-run
  php artisan users:marquer-google-only 12 --reset-password
TXT);
    }

    public function handle(): int
    {
        $identifiants = $this->argument('users');

        if (empty($identifiants)) {
            $this->error('Indiquez au moins un ID ou une adresse email.');

            return self::FAILURE;
        }

        $simulation = (bool) $this->option('dry-run');
        $regenerate = (bool) $this->option('reset-password');
        $lignes = [];
        $introuvables = [];
        $modifies = 0;

        foreach ($identifiants as $identifiant) {
            $identifiant = trim((string) $identifiant);
            $user = ctype_digit($identifiant)
                ? User::find((int) $identifiant)
                : User::whereRaw('LOWER(email) = ?', [mb_strtolower($identifiant)])->first();

            if (! $user) {
                $introuvables[] = $identifiant;

                continue;
            }

            $dejaMarque = (bool) $user->google_only;

            $lignes[] = [
                'ID' => $user->id,
                'Email' => $user->email,
                'Nom' => trim(($user->prenom ?? '').' '.($user->nom ?? '')),
                'Déjà marqué' => $dejaMarque ? 'oui' : 'non',
                'Action' => $simulation ? 'simulation' : ($dejaMarque ? 'inchangé' : 'marqué'),
            ];

            if (! $simulation) {
                $user->google_only = true;
                if ($regenerate) {
                    $user->mot_de_passe = Hash::make(Str::random(32));
                }
                $user->save();
                $modifies++;
            }
        }

        $this->table(['ID', 'Email', 'Nom', 'Déjà marqué', 'Action'], $lignes);

        if ($introuvables !== []) {
            $this->warn('Introuvable(s) : '.implode(', ', $introuvables));
        }

        $this->info($simulation
            ? 'Simulation terminée : aucune modification enregistrée.'
            : "Comptes traités : {$modifies}.");

        return self::SUCCESS;
    }
}
