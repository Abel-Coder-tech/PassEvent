<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale('fr');

        Paginator::defaultView('vendor.pagination.pass');
        Paginator::defaultSimpleView('vendor.pagination.pass');

        // Téléchargement de l'APK : lecture seule, aucun upload n'est exposé.
        Gate::define('download-app', function ($user): bool {
            if ($user instanceof \App\Models\Agent || $user instanceof \App\Models\AgentVente) {
                return true;
            }

            return $user instanceof \App\Models\User
                && in_array($user->role, ['admin', 'super_admin'], true);
        });

        // Limite "filet de sécurité" contre la haute fréquence. Le vrai verrou
        // (5 échecs / 15 min par compte, rotation d'IP) est dans
        // BloquerTentativesConnexion. Les limites ici sont volontairement plus
        // larges : un défi réussi doit pouvoir se terminer par une connexion.
        RateLimiter::for('login', function (Request $request) {
            $verrou = app(\App\Services\VerrouConnexionService::class);
            $identifiant = $verrou->identifiant($request);

            return [
                Limit::perMinute(30)->by('login-account:'.hash('sha256',
                    $verrou->espace($request).'|'.strtolower(trim((string) $identifiant)))),
                // Assez large pour toute une équipe derrière la même box.
                Limit::perMinute(120)->by('login-ip:'.(string) $request->ip()),
            ];
        });

        if (config('app.env') === 'production') {
            URL::forceScheme('https');

            // Cookies de session uniquement en HTTPS (défaut durci en production)
            config()->set('session.secure', env('SESSION_SECURE_COOKIE', true));
        }
    }
}
