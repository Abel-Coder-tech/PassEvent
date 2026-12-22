<?php

use App\Http\Controllers\Admin\AffiliationController as AdminAffiliationController;
use App\Http\Controllers\Admin\AgentController as AdminAgentController;
use App\Http\Controllers\Admin\AgentVenteController as AdminAgentVenteController;
use App\Http\Controllers\Admin\DemandeSuperAdminController;
use App\Http\Controllers\Admin\LotPhysiqueController as AdminLotPhysiqueController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Agent\AuthController as AgentAuthController;
use App\Http\Controllers\Agent\ScanController as AgentScanController;
use App\Http\Controllers\AgentVente\AuthController as AgentVenteAuthController;
use App\Http\Controllers\Affiliate\AuthController as AffiliateAuthController;
use App\Http\Controllers\Affiliate\DashboardController as AffiliateDashboardController;
use App\Http\Controllers\AppReleaseController;
use App\Http\Controllers\Auth\DefiSecuriteController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CodePromoController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvenementController;
use App\Http\Controllers\EvenementPublicController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\InscriptionController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PaiementController;
use App\Http\Controllers\ParametresController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\RappelController;
use App\Http\Controllers\RemboursementController;
use App\Http\Controllers\RetraitController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\SitePublicController;
use App\Http\Controllers\StatistiqueController;
use App\Http\Controllers\SuperAdmin\AffiliationController as SuperAdminAffiliationController;
use App\Http\Controllers\SuperAdmin\ParametresController as SuperAdminParametresController;
use App\Http\Controllers\SuperAdmin\LotPhysiqueController as SuperAdminLotPhysiqueController;
use App\Http\Controllers\SuperAdmin\QrExterneController;
use App\Http\Controllers\SuperAdmin\EvenementInterneController;
use App\Http\Controllers\SuperAdminAuthController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\TarifController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\VenteManuelleController;
use App\Models\Evenement;
use Illuminate\Support\Facades\Route;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

// ============================================================
// Routes publiques (participant)
// ============================================================
Route::get('/', [SitePublicController::class, 'accueil'])->name('accueil');
Route::get('/evenements', [EvenementPublicController::class, 'index'])->name('evenements.public');
Route::get('/evenements/{evenement}', [EvenementPublicController::class, 'show'])->name('evenements.public.show');
Route::get('/r/{code}', [EvenementPublicController::class, 'redirectAffilie'])->name('evenements.affilie.redirect');
Route::post('/evenements/{evenement}/achat', [EvenementPublicController::class, 'achat'])->name('evenements.achat')->middleware('throttle:5,1');
Route::post('/evenements/{evenement}/me-prevenir', [EvenementPublicController::class, 'alerterOuverture'])->name('evenements.me-prevenir')->middleware('throttle:10,1');
Route::post('/evenements/{evenement}/liste-attente', [EvenementPublicController::class, 'inscrireListeAttente'])->name('evenements.liste-attente')->middleware('throttle:10,1');
Route::post('/evenements/{evenement}/contacter-organisateur', [EvenementPublicController::class, 'contacterOrganisateur'])->name('evenements.contacter-organisateur')->middleware('throttle:5,10');

Route::get('/paiement/callback', [PaiementController::class, 'callback'])->name('paiement.callback')->middleware('throttle:20,5');
Route::get('/marketing/callback', [MarketingController::class, 'callback'])->name('marketing.callback')->middleware('throttle:20,5');
Route::post('/paiement/webhook', [PaiementController::class, 'webhook'])->name('paiement.webhook')->middleware('throttle:120,1');

Route::get('/paiement/{ticket}', [PaiementController::class, 'show'])->name('paiement.show');
Route::get('/paiement/lien/{ticket}', [PaiementController::class, 'accederDepuisLien'])->name('paiement.acces-lien')->middleware('signed');
Route::get('/confirmation/{ticket}', [PaiementController::class, 'confirmation'])->name('confirmation.show');

Route::get('/recuperer', [TicketController::class, 'recuperer'])->name('tickets.recuperer');
Route::post('/recuperer', [TicketController::class, 'rechercher'])->name('tickets.rechercher')->middleware('throttle:3,1');
Route::get('/ticket/{ticket}/telecharger', [TicketController::class, 'downloadTicket'])->name('tickets.telecharger')->middleware('signed');
Route::get('/ticket/{ticket}/telecharger-tous', [TicketController::class, 'downloadAll'])->name('tickets.telecharger-tous')->middleware('signed');

Route::get('/aide', [SitePublicController::class, 'aide'])->name('aide');
Route::get('/demo', [SitePublicController::class, 'demo'])->name('demo');
Route::get('/contact', [SitePublicController::class, 'contact'])->name('contact');
Route::post('/contact', [SitePublicController::class, 'contactStore'])->name('contact.store')->middleware('throttle:3,10');
Route::get('/confidentialite', [SitePublicController::class, 'confidentialite'])->name('confidentialite');
Route::post('/consentement', [SitePublicController::class, 'inscrireConsentement'])->name('consentement.inscrire');
Route::get('/cgu', [SitePublicController::class, 'cgu'])->name('cgu');
Route::get('/mentions-legales', [SitePublicController::class, 'mentionsLegales'])->name('mentions-legales');
Route::get('/politique-remboursement', [SitePublicController::class, 'politiqueRemboursement'])->name('politique-remboursement');
Route::get('/conditions-generales-de-vente', [SitePublicController::class, 'cgv'])->name('cgv');
Route::get('/langue/{langue}', function (string $langue) {
    abort_unless(in_array($langue, \App\Http\Middleware\DefinirLangue::LANGUES, true), 404);

    return redirect()->back(fallback: route('accueil'))
        ->withCookie(cookie()->forever(\App\Http\Middleware\DefinirLangue::COOKIE, $langue));
})->name('langue.changer');
Route::get('/affiliation', [SitePublicController::class, 'affiliation'])->name('affiliation');

// Newsletter
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])->name('newsletter.subscribe')->middleware('throttle:3,10');
Route::post('/newsletter/unsubscribe', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe')->middleware('throttle:5,10');

// Google OAuth
Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('google.redirect');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');

// ============================================================
// Routes de connexion & inscription
// ============================================================
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.post')->middleware(['connexion.verrou', 'throttle:login']);
// Défi anti-robot après trop d'échecs : hors middleware de verrou (sinon boucle).
Route::post('/securite/defi', [DefiSecuriteController::class, 'verifier'])
    ->name('securite.defi')->middleware('throttle:10,1');
Route::prefix('inscription')->name('inscriptions.')->group(function () {
    Route::get('/', [InscriptionController::class, 'step0'])->name('organisateur');
    Route::post('/email', [InscriptionController::class, 'sendOtp'])->name('send-otp')->middleware('throttle:3,1');
    Route::get('/verifier', [InscriptionController::class, 'showVerify'])->name('verify');
    Route::post('/verifier', [InscriptionController::class, 'verifyOtp'])->name('verify-otp')->middleware('throttle:5,1');
    Route::post('/renvoyer', [InscriptionController::class, 'resendOtp'])->name('resend-otp')->middleware('throttle:2,30');
    Route::get('/identite', [InscriptionController::class, 'step1'])->name('identity');
    Route::post('/identite', [InscriptionController::class, 'postStep1'])->name('post-identity');
    Route::post('/resoumettre', [InscriptionController::class, 'resubmit'])->name('resubmit')->middleware(['auth', 'gestion.org']);
});

// Mot de passe oublié
Route::get('/mot-de-passe-oublie', [ForgotPasswordController::class, 'showForm'])->name('password.request');
Route::post('/mot-de-passe-oublie', [ForgotPasswordController::class, 'sendResetCode'])->name('password.email')->middleware('throttle:3,1');
Route::post('/mot-de-passe-oublie/renvoyer', [ForgotPasswordController::class, 'resendResetCode'])->name('password.resend')->middleware('throttle:2,30');
Route::post('/mot-de-passe-oublie/verifier', [ForgotPasswordController::class, 'verifyResetCode'])->name('password.verify')->middleware('throttle:5,1');
Route::post('/mot-de-passe-oublie/reinitialiser', [ForgotPasswordController::class, 'reset'])->name('password.update')->middleware('throttle:5,1');

// ============================================================
// Routes super admin
// ============================================================
Route::prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/login', [SuperAdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [SuperAdminAuthController::class, 'login'])->name('login.post')->middleware(['connexion.verrou', 'throttle:login']);

    Route::middleware(['superadmin', 'no_cache'])->group(function () {
        Route::post('/logout', [SuperAdminAuthController::class, 'logout'])->name('logout');

        // Premiere connexion d'un membre de l'equipe : changement de mot de passe force
        Route::get('/premiere-connexion', [SuperAdminController::class, 'premiereConnexion'])->name('premiere-connexion');
        Route::post('/premiere-connexion', [SuperAdminController::class, 'enregistrerPremiereConnexion'])->name('premiere-connexion.post');

        Route::middleware(['no_cache', 'equipe_permission'])->group(function () {
            Route::get('/', [SuperAdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/utilisateurs', [SuperAdminController::class, 'utilisateurs'])->name('utilisateurs');
        Route::get('/organisateurs', [SuperAdminController::class, 'organisateurs'])->name('organisateurs');
        Route::post('/organisateurs/creer', [SuperAdminController::class, 'creerOrganisateur'])->name('organisateurs.creer');
        Route::post('/organisateurs/{user}/suspendre', [SuperAdminController::class, 'suspendreOrganisateur'])->name('organisateurs.suspendre');
        Route::post('/organisateurs/{user}/reactiver', [SuperAdminController::class, 'reactiverOrganisateur'])->name('organisateurs.reactiver');
        Route::post('/organisateurs/{user}/approuver', [SuperAdminController::class, 'approuverOrganisateur'])->name('organisateurs.approuver');
        Route::post('/organisateurs/{user}/rejeter', [SuperAdminController::class, 'rejeterOrganisateur'])->name('organisateurs.rejeter');
        Route::post('/organisateurs/{user}/corrections', [SuperAdminController::class, 'demanderCorrectionsOrganisateur'])->name('organisateurs.corrections');
        Route::post('/organisateurs/{user}/supprimer', [SuperAdminController::class, 'supprimerOrganisateur'])->name('organisateurs.supprimer');
        Route::get('/organisateurs-corbeille', [SuperAdminController::class, 'corbeilleOrganisateurs'])->name('organisateurs.corbeille');
        Route::post('/organisateurs-corbeille/{id}/restaurer', [SuperAdminController::class, 'restaurerOrganisateur'])->whereNumber('id')->name('organisateurs.restaurer');
        Route::post('/organisateurs-corbeille/{id}/supprimer-definitivement', [SuperAdminController::class, 'supprimerDefinitivementOrganisateur'])->whereNumber('id')->name('organisateurs.supprimer-definitivement');
        Route::post('/organisateurs/{user}/rappel', [SuperAdminController::class, 'rappelProfilOrganisateur'])->name('organisateurs.rappel');
        Route::post('/organisateurs/{user}/email', [SuperAdminController::class, 'envoyerEmailOrganisateur'])->name('organisateurs.email');
        Route::get('/organisateurs/{user}', [SuperAdminController::class, 'voirOrganisateur'])->name('organisateurs.voir');
        Route::get('/organisateurs/{user}/retraits-excel', [SuperAdminController::class, 'exporterRetraitsOrganisateur'])->name('organisateurs.retraits-excel');
        Route::get('/organisateurs/{user}/contrat', [SuperAdminController::class, 'voirContrat'])->name('organisateurs.contrat');
        Route::post('/organisateurs/{user}/contrat/figer', [\App\Http\Controllers\ContratOrganisateurController::class, 'figer'])->name('organisateurs.contrat.figer');
        Route::get('/organisateurs/{user}/contrat/fige', [\App\Http\Controllers\ContratOrganisateurController::class, 'voirFige'])->name('organisateurs.contrat.fige');
        Route::post('/organisateurs/{user}/contrat/transmis', [\App\Http\Controllers\ContratOrganisateurController::class, 'transmis'])->name('organisateurs.contrat.transmis');
        Route::post('/organisateurs/{user}/contrat/signe', [\App\Http\Controllers\ContratOrganisateurController::class, 'signe'])->name('organisateurs.contrat.signe');
        Route::get('/organisateurs/{user}/contrat/signe', [\App\Http\Controllers\ContratOrganisateurController::class, 'voirSigne'])->name('organisateurs.contrat.signe.voir');
        Route::post('/organisateurs/{user}/mandat', [\App\Http\Controllers\MandatGestionController::class, 'enregistrer'])->name('organisateurs.mandat.enregistrer');
        Route::post('/organisateurs/{user}/mandat/retirer', [\App\Http\Controllers\MandatGestionController::class, 'retirerPourOrganisateur'])->name('organisateurs.mandat.retirer');
        Route::get('/organisateurs/{user}/mandat/modele', [\App\Http\Controllers\MandatGestionController::class, 'modele'])->name('organisateurs.mandat.modele');
        Route::get('/organisateurs/{user}/mandat/declaration', [\App\Http\Controllers\MandatGestionController::class, 'voir'])->name('organisateurs.mandat.voir');
        Route::get('/organisateurs/{user}/mandat/justificatif', [\App\Http\Controllers\MandatGestionController::class, 'voirJustificatif'])->name('organisateurs.mandat.justificatif');
        Route::post('/organisateurs/{user}/gerer', [\App\Http\Controllers\GestionOrganisateurController::class, 'demarrer'])->name('organisateurs.gerer');
        Route::get('/evenements', [SuperAdminController::class, 'evenements'])->name('evenements');
        Route::post('/evenements/{evenement}/suspendre', [SuperAdminController::class, 'suspendreEvenement'])->name('evenements.suspendre');
        Route::post('/evenements/{evenement}/masquer', [SuperAdminController::class, 'masquerEvenement'])->name('evenements.masquer');
        Route::delete('/evenements/{evenement}', [SuperAdminController::class, 'supprimerEvenement'])->name('evenements.supprimer');
        Route::post('/evenements/{evenement}/mettre-en-avant', [SuperAdminController::class, 'mettreEnAvant'])->name('evenements.mettre-en-avant');
        Route::post('/evenements/{evenement}/a-la-une', [SuperAdminController::class, 'toggleALaUne'])->name('evenements.a-la-une');
        Route::post('/evenements/{evenement}/a-la-une/ordre/{direction}', [SuperAdminController::class, 'ordreALaUne'])->name('evenements.a-la-une.ordre');
        Route::get('/evenements/{evenement}', [SuperAdminController::class, 'voirEvenement'])->name('evenements.voir');
        Route::post('/evenements/{evenement}/controles', [SuperAdminController::class, 'updateControlesEvenement'])->name('evenements.controles');
        Route::post('/organisateurs/{user}/controles', [SuperAdminController::class, 'updateControlesOrganisateur'])->name('organisateurs.controles');
        Route::post('/organisateurs/{user}/attribuer-agents', [SuperAdminController::class, 'attribuerAgents'])->name('organisateurs.attribuer-agents');
        Route::delete('/organisateurs/attributions/{attribution}', [SuperAdminController::class, 'supprimerAttribution'])->name('organisateurs.attribution-supprimer');
        Route::post('/organisateurs/{user}/vente-especes', [SuperAdminController::class, 'definirVenteEspeces'])->name('organisateurs.vente-especes');
        Route::post('/organisateurs/{user}/commission', [SuperAdminController::class, 'definirCommission'])->name('organisateurs.commission');
        Route::post('/organisateurs/{user}/commission-physique', [SuperAdminController::class, 'definirCommissionPhysique'])->name('organisateurs.commission-physique');
        Route::post('/organisateurs/{user}/controle-reset', [SuperAdminController::class, 'reinitialiserControle'])->name('organisateurs.controle-reset');
        Route::get('/transactions', [SuperAdminController::class, 'transactions'])->name('transactions');
        Route::get('/tickets', [SuperAdminController::class, 'tickets'])->name('tickets');
        Route::post('/tickets/{ticket}/renvoyer', [SuperAdminController::class, 'renvoyerTicket'])->name('tickets.renvoyer');
        Route::get('/acheteurs', [SuperAdminController::class, 'acheteurs'])->name('acheteurs');
        Route::get('/acheteurs/export', [SuperAdminController::class, 'acheteursExport'])->name('acheteurs.export');
        Route::get('/scans', [SuperAdminController::class, 'scans'])->name('scans');
        // Événements internes (masqués du public) : création, tarifs et agents
        Route::get('/evenements-internes', [EvenementInterneController::class, 'index'])->name('evenements-internes');
        Route::get('/evenements-internes/creer', [EvenementInterneController::class, 'create'])->name('evenements-internes.creer');
        Route::post('/evenements-internes', [EvenementInterneController::class, 'store'])->name('evenements-internes.store');
        Route::get('/evenements-internes/{evenement}', [EvenementInterneController::class, 'show'])->name('evenements-internes.voir');
        Route::post('/evenements-internes/{evenement}/agents', [EvenementInterneController::class, 'ajouterAgent'])->name('evenements-internes.agents');
        Route::post('/evenements-internes/{evenement}/agents/{id}/basculer', [EvenementInterneController::class, 'basculerAgent'])->whereNumber('id')->name('evenements-internes.agents.basculer');
        // QR codes pour des événements hors plateforme (template commun aux lots physiques)
        Route::get('/qr-externes', [QrExterneController::class, 'index'])->name('qr-externes');
        Route::post('/qr-externes', [QrExterneController::class, 'store'])->name('qr-externes.store');
        Route::get('/qr-externes/{lot}/qr-pdf', [QrExterneController::class, 'telechargerQr'])->name('qr-externes.qr-pdf');
        Route::delete('/qr-externes/{lot}', [QrExterneController::class, 'destroy'])->name('qr-externes.supprimer');
        Route::get('/tickets-physiques', [SuperAdminLotPhysiqueController::class, 'index'])->name('tickets-physiques');
        Route::get('/tickets-physiques/creer', [SuperAdminLotPhysiqueController::class, 'create'])->name('tickets-physiques.creer');
        Route::get('/tickets-physiques/planches', [SuperAdminLotPhysiqueController::class, 'telechargerPlanches'])->name('tickets-physiques.planches');
        Route::post('/tickets-physiques/evenements', [SuperAdminLotPhysiqueController::class, 'getEvenements'])->name('tickets-physiques.evenements');
        Route::post('/tickets-physiques/tarifs', [SuperAdminLotPhysiqueController::class, 'getTarifs'])->name('tickets-physiques.tarifs');
        Route::post('/tickets-physiques', [SuperAdminLotPhysiqueController::class, 'store'])->name('tickets-physiques.store');
        Route::get('/tickets-physiques/{lot}', [SuperAdminLotPhysiqueController::class, 'show'])->name('tickets-physiques.voir');
        Route::get('/tickets-physiques/{lot}/planche', [SuperAdminLotPhysiqueController::class, 'telechargerPlanche'])->name('tickets-physiques.planche');
        Route::get('/tickets-physiques/{lot}/template', [SuperAdminLotPhysiqueController::class, 'showTemplate'])->name('tickets-physiques.template');
        Route::post('/tickets-physiques/{lot}/template', [SuperAdminLotPhysiqueController::class, 'saveTemplate'])->name('tickets-physiques.template.save');
        Route::get('/tickets-physiques/{lot}/apercu', [SuperAdminLotPhysiqueController::class, 'previewTemplate'])->name('tickets-physiques.template.preview');
        Route::post('/tickets-physiques/{lot}/transmettre', [SuperAdminLotPhysiqueController::class, 'transmettre'])->name('tickets-physiques.transmettre');
        Route::post('/tickets-physiques/{lot}/tickets/{ticket}/annuler', [SuperAdminLotPhysiqueController::class, 'annulerTicket'])->name('tickets-physiques.annuler');
        Route::post('/tickets-physiques/{lot}/action-masse', [SuperAdminLotPhysiqueController::class, 'actionMasse'])->name('tickets-physiques.action-masse');
        Route::delete('/tickets-physiques/{lot}', [SuperAdminLotPhysiqueController::class, 'destroy'])->name('tickets-physiques.supprimer');
        Route::get('/statistiques', [SuperAdminController::class, 'statistiques'])->name('statistiques');
        Route::get('/securite', [SuperAdminController::class, 'securite'])->name('securite');
        Route::get('/journal-securite', [\App\Http\Controllers\SuperAdmin\JournalSecuriteController::class, 'index'])->name('journal-securite');
        Route::post('/journal-securite/bloquer', [\App\Http\Controllers\SuperAdmin\JournalSecuriteController::class, 'bloquer'])->name('journal-securite.bloquer');
        Route::delete('/journal-securite/ips/{ipBloquee}', [\App\Http\Controllers\SuperAdmin\JournalSecuriteController::class, 'debloquer'])->name('journal-securite.debloquer');
        Route::get('/consentements', [SuperAdminController::class, 'consentements'])->name('consentements');
        Route::get('/consentements/export', [SuperAdminController::class, 'consentementsExport'])->name('consentements.export');
        Route::get('/notifications', [SuperAdminController::class, 'notifications'])->name('notifications');
        Route::get('/campagnes-marketing', [SuperAdminController::class, 'campagnesMarketing'])->name('campagnes-marketing');
        Route::get('/campagnes-marketing/{message}', [SuperAdminController::class, 'voirCampagne'])->name('campagnes-marketing.show');
        Route::post('/notifications/{message}/lire', [SuperAdminController::class, 'lireNotification'])->name('notifications.lire');
        Route::post('/notifications/{message}/repondre', [SuperAdminController::class, 'repondreNotification'])->name('notifications.repondre');
        Route::delete('/notifications/{message}', [SuperAdminController::class, 'supprimerNotification'])->name('notifications.supprimer');
        Route::get('/parametres', [SuperAdminController::class, 'parametres'])->name('parametres');
        Route::get('/parametres/commission-physique', [SuperAdminParametresController::class, 'index'])->name('parametres.commission-physique');
        Route::put('/parametres/commission-physique', [SuperAdminParametresController::class, 'updateCommissionPhysique'])->name('parametres.commission-physique.update');
        Route::put('/parametres/commission-defaut', [SuperAdminParametresController::class, 'updateCommissionDefaut'])->name('parametres.commission-defaut.update');
        Route::put('/parametres/profil', [SuperAdminController::class, 'updateParametresProfil'])->name('parametres.profil.update');
        Route::put('/parametres/reseaux', [SuperAdminController::class, 'updateParametresReseaux'])->name('parametres.reseaux.update');
        Route::put('/parametres/suivi', [SuperAdminController::class, 'updateParametresSuivi'])->name('parametres.suivi.update');
        Route::get('/retraits', [SuperAdminController::class, 'retraits'])->name('retraits');
        Route::post('/retraits/{withdrawal}/approuver', [SuperAdminController::class, 'approuverRetrait'])->name('retraits.approuver');
        Route::post('/retraits/{withdrawal}/confirmer', [SuperAdminController::class, 'confirmerRetrait'])->name('retraits.confirmer');
        Route::post('/retraits/{withdrawal}/rejeter', [SuperAdminController::class, 'rejeterRetrait'])->name('retraits.rejeter');

        // Programme d'affiliation : comptes, commissions et reversements
        Route::prefix('affiliations')->name('affiliations.')->group(function () {
            Route::get('/', [SuperAdminAffiliationController::class, 'index'])->name('index');
            Route::get('/dashboard', [SuperAdminAffiliationController::class, 'dashboard'])->name('dashboard');
            Route::get('/commissions', [SuperAdminAffiliationController::class, 'commissions'])->name('commissions');
            Route::post('/commissions/{commission}/annuler', [SuperAdminAffiliationController::class, 'annulerCommission'])->name('commissions.annuler');
            Route::get('/reversements', [SuperAdminAffiliationController::class, 'reversements'])->name('reversements');
            Route::post('/reversements/{payout}/approuver', [SuperAdminAffiliationController::class, 'approuverReversement'])->name('reversements.approuver');
            Route::post('/reversements/{payout}/confirmer', [SuperAdminAffiliationController::class, 'confirmerReversement'])->name('reversements.confirmer');
            Route::post('/reversements/{payout}/rejeter', [SuperAdminAffiliationController::class, 'rejeterReversement'])->name('reversements.rejeter');
            Route::get('/{affiliate}', [SuperAdminAffiliationController::class, 'show'])->name('show');
            Route::post('/{affiliate}/statut', [SuperAdminAffiliationController::class, 'basculerStatut'])->name('statut');
        });
        Route::get('/demandes-modification-tarifs', [SuperAdminController::class, 'demandesModificationTarifs'])->name('demandes-modification-tarifs');
        Route::post('/demandes-modification-tarifs/{demande}/approuver', [SuperAdminController::class, 'approuverDemandeModificationTarif'])->name('demandes-modification-tarifs.approuver');
        Route::post('/demandes-modification-tarifs/{demande}/refuser', [SuperAdminController::class, 'refuserDemandeModificationTarif'])->name('demandes-modification-tarifs.refuser');
        Route::get('/logs', [SuperAdminController::class, 'logsSysteme'])->name('logs');
        Route::get('/moderation', [SuperAdminController::class, 'moderation'])->name('moderation');
        Route::get('/remboursements', [SuperAdminController::class, 'demandesRemboursement'])->name('remboursements.demandes');
        Route::get('/newsletter', [SuperAdminController::class, 'newsletter'])->name('newsletter');
        Route::post('/newsletter/envoyer', [SuperAdminController::class, 'envoyerNewsletter'])->name('newsletter.envoyer');
        Route::get('/remboursements/{demande}', [SuperAdminController::class, 'voirDemandeRemboursement'])->name('remboursements.voir');
        Route::post('/remboursements/{demande}/approuver', [SuperAdminController::class, 'approuverDemandeRemboursement'])->name('remboursements.approuver');
        Route::post('/remboursements/{demande}/confirmer', [SuperAdminController::class, 'confirmerRemboursement'])->name('remboursements.confirmer');
        Route::post('/remboursements/{demande}/refuser', [SuperAdminController::class, 'refuserDemandeRemboursement'])->name('remboursements.refuser');
        Route::get('/support', [SuperAdminController::class, 'support'])->name('support');
        Route::post('/support/verifier', [SuperAdminController::class, 'supportVerifier'])->name('support.verifier');
        Route::post('/support/confirmer', [SuperAdminController::class, 'supportConfirmer'])->name('support.confirmer');
        Route::post('/support/recreer', [SuperAdminController::class, 'supportRecreer'])->name('support.recreer');
        Route::post('/support/supprimer', [SuperAdminController::class, 'supportSupprimer'])->name('support.supprimer');
        Route::post('/support/renvoyer-email', [SuperAdminController::class, 'supportRenvoyerEmail'])->name('support.renvoyer-email');
        Route::post('/support/renvoyer-apercu', [SuperAdminController::class, 'supportApercuEmail'])->name('support.renvoyer-apercu');
        Route::post('/support/rembourser', [SuperAdminController::class, 'supportRembourser'])->name('support.rembourser');
        Route::post('/support/tarifs', [SuperAdminController::class, 'supportTarifs'])->name('support.tarifs');
        Route::post('/support/incident-message', [SuperAdminController::class, 'supportVoirIncident'])->name('support.incident-message');

            // ---- Gestion de l'equipe (super_admin uniquement, verifie dans le controleur) ----
            Route::get('/parametres/equipe/{membre}', [SuperAdminController::class, 'voirMembreEquipe'])->name('parametres.equipe.voir');
            Route::post('/parametres/equipe', [SuperAdminController::class, 'ajouterMembreEquipe'])->name('parametres.equipe.ajouter');
            Route::post('/parametres/equipe/{membre}/roles', [SuperAdminController::class, 'majRolesMembreEquipe'])->name('parametres.equipe.roles');
            Route::post('/parametres/equipe/{membre}/statut', [SuperAdminController::class, 'basculerStatutMembreEquipe'])->name('parametres.equipe.statut');
            Route::post('/parametres/equipe/{membre}/reinit-mdp', [SuperAdminController::class, 'reinitialiserMdpMembreEquipe'])->name('parametres.equipe.reinit');
            Route::post('/parametres/equipe/{membre}/renvoyer-email', [SuperAdminController::class, 'renvoyerEmailEquipe'])->name('parametres.equipe.renvoyer-email');
            Route::delete('/parametres/equipe/{membre}', [SuperAdminController::class, 'supprimerMembreEquipe'])->name('parametres.equipe.supprimer');
        });
    });
});

// ---- Portail dedie aux membres de l'equipe (URLs /equipe distinctes de l'admin et du superadmin) ----
Route::prefix('equipe')->name('equipe.')->middleware('no_cache')->group(function () {
    Route::get('/', [SuperAdminAuthController::class, 'portail'])->name('portail');
    Route::get('/login', [SuperAdminAuthController::class, 'showLoginFormEquipe'])->name('login');
    Route::post('/login', [SuperAdminAuthController::class, 'loginEquipe'])->name('login.post')->middleware(['connexion.verrou', 'throttle:login']);

    Route::get('/premiere-connexion', [SuperAdminController::class, 'premiereConnexion'])->name('premiere-connexion');
    Route::post('/premiere-connexion', [SuperAdminController::class, 'enregistrerPremiereConnexion'])->name('premiere-connexion.post');

    Route::middleware(['equipe_permission'])->group(function () {
        Route::get('/dashboard', [SuperAdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/organisateurs', [SuperAdminController::class, 'organisateurs'])->name('organisateurs');
        Route::get('/organisateurs/{user}', [SuperAdminController::class, 'voirOrganisateur'])->name('organisateurs.voir');
        Route::get('/retraits', [SuperAdminController::class, 'retraits'])->name('retraits');
        Route::get('/remboursements', [SuperAdminController::class, 'demandesRemboursement'])->name('remboursements.demandes');
        Route::get('/remboursements/{demande}', [SuperAdminController::class, 'voirDemandeRemboursement'])->name('remboursements.voir');
        Route::get('/notifications', [SuperAdminController::class, 'notifications'])->name('notifications');
        Route::get('/support', [SuperAdminController::class, 'support'])->name('support');
    });
});
// Routes globales Spatie Sitemap
Route::middleware(['auth', 'gestion.org', 'compte_incomplet'])->get('/generate-sitemap', function () {
    $sitemap = Sitemap::create()
        ->add(Url::create(url('/')))
        ->add(Url::create(url('/evenements')))
        ->add(Url::create(url('/inscription')))
        ->add(Url::create(url('/contact')))
        ->add(Url::create(url('/aide')))
        ->add(Url::create(url('/cgu')))
        ->add(Url::create(url('/confidentialite')))
        ->add(Url::create(url('/mentions-legales')))
        ->add(Url::create(url('/politique-remboursement')))
        ->add(Url::create(url('/conditions-generales-de-vente')))
        ->add(Url::create(url('/affiliation')))
        ->add(Url::create(url('/contrat-prestation')));

    Evenement::where('statut', '=', 'publié', 'and')->visiblesPublic()->get()->each(function ($evenement) use ($sitemap) {
        $sitemap->add(
            Url::create(url('/evenements/'.$evenement->slug))
                ->setLastModificationDate($evenement->updated_at ? \Carbon\Carbon::parse($evenement->updated_at) : \Carbon\Carbon::now())
        );
    });

    $sitemap->writeToFile(public_path('sitemap.xml'));

    return 'Sitemap généré avec succès';
});

// ============================================================
// Routes agent de scan
// ============================================================
Route::prefix('agent')->name('agent.')->group(function () {
    Route::get('/connexion', [AgentAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/connexion', [AgentAuthController::class, 'login'])->name('login.post')->middleware(['connexion.verrou', 'throttle:login']);

    Route::middleware(['agent', 'no_cache'])->group(function () {
        Route::post('/deconnexion', [AgentAuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [AgentAuthController::class, 'dashboard'])->name('dashboard');

        Route::get('/scan/pin', [AgentScanController::class, 'verifyPin'])->name('scan.pin');
        Route::post('/scan/pin', [AgentScanController::class, 'checkPin'])->name('scan.check-pin');
        Route::get('/scan', [AgentScanController::class, 'index'])->name('scan.index');
        Route::post('/scan/verifier', [AgentScanController::class, 'verifier'])->name('scan.verifier');
        Route::get('/scan/historique', [AgentScanController::class, 'historiqueJson'])->name('scan.historique');
        Route::get('/scan/quitter', [AgentScanController::class, 'exitScan'])->name('scan.exit');
    });
});

// ============================================================
// Routes agent de vente
// ============================================================
Route::prefix('vente')->name('agent-vente.')->group(function () {
    Route::get('/connexion', [AgentVenteAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/connexion', [AgentVenteAuthController::class, 'login'])->name('login.post')->middleware(['connexion.verrou', 'throttle:login']);

    Route::middleware(['agent_vente', 'no_cache'])->group(function () {
        Route::post('/deconnexion', [AgentVenteAuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [AgentVenteAuthController::class, 'dashboard'])->name('dashboard');
        Route::post('/vendre', [AgentVenteAuthController::class, 'vendre'])->name('vendre');
        Route::get('/paiement/{ticket}', [AgentVenteAuthController::class, 'payer'])->name('paiement');
        Route::get('/historique', [AgentVenteAuthController::class, 'historiqueJson'])->name('historique.json');
        Route::get('/historique/ventes', [AgentVenteAuthController::class, 'historique'])->name('historique');
        Route::get('/tickets/{ticket}/pdf', [AgentVenteAuthController::class, 'downloadPdf'])->name('ticket.pdf');
    });
});

// ============================================================
// Routes espace affilie (compte distinct, organisateurs exclus)
// ============================================================
Route::prefix('affilie')->name('affiliate.')->group(function () {
    Route::get('/connexion', [AffiliateAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/connexion', [AffiliateAuthController::class, 'login'])->name('login.post')->middleware(['connexion.verrou', 'throttle:login']);
    Route::get('/mot-de-passe-oublie', [AffiliateAuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [AffiliateAuthController::class, 'sendPasswordResetCode'])->name('password.email')->middleware('throttle:3,1');
    Route::post('/verifier-code-reinitialisation', [AffiliateAuthController::class, 'verifyPasswordResetCode'])->name('password.verify')->middleware('throttle:5,1');
    Route::get('/reinitialiser-mot-de-passe', [AffiliateAuthController::class, 'showResetPasswordForm'])->name('password.reset-form');
    Route::post('/reinitialiser-mot-de-passe', [AffiliateAuthController::class, 'resetPassword'])->name('password.update')->middleware('throttle:5,1');
    Route::get('/inscription', [AffiliateAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/inscription', [AffiliateAuthController::class, 'sendRegisterCode'])->name('register.send-code')->middleware('throttle:3,1');
    Route::get('/inscription/verifier', [AffiliateAuthController::class, 'showRegisterVerify'])->name('register.verify');
    Route::post('/inscription/verifier', [AffiliateAuthController::class, 'verifyRegisterCode'])->name('register.verify-code')->middleware('throttle:5,1');
    Route::post('/inscription/renvoyer', [AffiliateAuthController::class, 'resendRegisterCode'])->name('register.resend-code')->middleware('throttle:2,30');
    Route::get('/inscription/identite', [AffiliateAuthController::class, 'showIdentity'])->name('register.identity');
    Route::post('/inscription/identite', [AffiliateAuthController::class, 'register'])->name('register.post')->middleware('throttle:5,1');
    Route::get('/auth/google', [AffiliateAuthController::class, 'googleRedirect'])->name('google');

    Route::middleware(['affiliate', 'no_cache'])->group(function () {
        Route::post('/deconnexion', [AffiliateAuthController::class, 'logout'])->name('logout');

        Route::get('/dashboard', [AffiliateDashboardController::class, 'index'])->name('dashboard');
        Route::get('/liens', [AffiliateDashboardController::class, 'liens'])->name('liens');
        Route::get('/evenements/{evenement}', [AffiliateDashboardController::class, 'evenement'])->name('evenements.show');
        Route::post('/liens/{evenement}/generer', [AffiliateDashboardController::class, 'genererLien'])->name('liens.generer');
        Route::post('/liens/{link}/toggle', [AffiliateDashboardController::class, 'toggleLien'])->name('liens.toggle');
        Route::delete('/liens/{link}', [AffiliateDashboardController::class, 'supprimerLien'])->name('liens.destroy');
        Route::get('/commissions', [AffiliateDashboardController::class, 'commissions'])->name('commissions');
        Route::get('/paiements', [AffiliateDashboardController::class, 'paiements'])->name('paiements');
        Route::post('/paiements', [AffiliateDashboardController::class, 'demanderPaiement'])->name('paiements.demander');
        Route::get('/profil', [AffiliateDashboardController::class, 'profil'])->name('profil');
        Route::post('/profil', [AffiliateDashboardController::class, 'majProfil'])->name('profil.update');
        Route::post('/profil/mot-de-passe', [AffiliateDashboardController::class, 'majMotDePasse'])->name('profil.password');
    });
});

// Téléchargement de l'APK : session organisateur OU token d'agent, avec lien
// signé de 15 minutes. Aucune route d'upload n'est exposée.
Route::middleware(['auth:web,sanctum', 'no_cache', 'compte_incomplet'])->group(function () {
    Route::get('/app/paxagent/{release}', [AppReleaseController::class, 'download'])
        ->name('app.download');
});

// Lien du mail de création d'agent : l'agent n'a pas encore de session, la
// signature (7 jours) et le contrôle « compte actif » font office d'accès.
Route::get('/app/paxagent/agent/{type}/{agent}', [AppReleaseController::class, 'downloadForAgent'])
    ->whereIn('type', ['scan', 'vente'])
    ->whereNumber('agent')
    ->middleware(['no_cache', 'throttle:20,1'])
    ->name('app.download.agent');

// ============================================================
// Routes protégées (admin)
// ============================================================
Route::middleware(['auth', 'gestion.org', 'compte_actif', 'no_cache', 'compte_incomplet'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/tutoriel/termine', [\App\Http\Controllers\TutorielController::class, 'terminer'])->name('tutoriel.termine');
    Route::post('/gestion/quitter', [\App\Http\Controllers\GestionOrganisateurController::class, 'quitter'])->name('admin.gestion.quitter');
    Route::post('/mandat/accorder', [\App\Http\Controllers\MandatGestionController::class, 'accorder'])->name('admin.mandat.accorder');
    Route::post('/mandat/retirer', [\App\Http\Controllers\MandatGestionController::class, 'retirer'])->name('admin.mandat.retirer');
    Route::get('/mandat/declaration', [\App\Http\Controllers\MandatGestionController::class, 'declaration'])->name('admin.mandat.declaration');
    Route::get('/journal-paxevent', [\App\Http\Controllers\GestionOrganisateurController::class, 'journal'])->name('admin.gestion.journal');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::prefix('profil')->name('profil.')->group(function () {
        Route::get('/incomplet', [ProfilController::class, 'incomplet'])->name('incomplet');
        Route::get('/type', [ProfilController::class, 'step2'])->name('step2');
        Route::post('/type', [ProfilController::class, 'postStep2'])->name('post-step2');
        Route::get('/recapitulatif', [ProfilController::class, 'recap'])->name('recap');
        Route::post('/soumettre', [ProfilController::class, 'submit'])->name('submit');
    });

    Route::prefix('parametres')->name('parametres.')->group(function () {
        Route::get('/', [ParametresController::class, 'index'])->name('index');
        Route::put('/profil', [ParametresController::class, 'profil'])->name('profil.update');
        Route::delete('/avatar', [ParametresController::class, 'supprimerAvatar'])->name('avatar.delete');
        Route::put('/securite', [ParametresController::class, 'securite'])->name('securite.update');
        Route::put('/notifications', [ParametresController::class, 'notifications'])->name('notifications.update');
        Route::put('/scan', [ParametresController::class, 'scan'])->name('scan.update');
        Route::post('/supprimer-compte', [ParametresController::class, 'supprimerCompte'])->name('compte.delete');
        Route::post('/numeros-retrait', [ParametresController::class, 'storeNumeroRetrait'])->middleware('throttle:3,1')->name('numeros-retrait.store');
        Route::delete('/numeros-retrait/{numero}', [ParametresController::class, 'destroyNumeroRetrait'])->name('numeros-retrait.destroy');
    });

    Route::get('/contrat-prestation', [EvenementController::class, 'contratPrestation'])->name('contrat-prestation');
});

Route::middleware(['auth', 'gestion.org', 'compte_actif', 'no_cache', 'compte_incomplet'])->group(function () {
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('evenements', EvenementController::class);

        Route::get('/evenements/{evenement}/tarifs', [TarifController::class, 'index'])->name('tarifs.index');
        Route::get('/evenements/{evenement}/tarifs/create', [TarifController::class, 'create'])->name('tarifs.create');
        Route::post('/evenements/{evenement}/tarifs/{tarif}/liste-attente/notifier', [TarifController::class, 'notifierListeAttente'])->name('tarifs.liste-attente.notifier');
        Route::post('/evenements/{evenement}/tarifs', [TarifController::class, 'store'])->name('tarifs.store');
        Route::get('/evenements/{evenement}/tarifs/{tarif}/edit', [TarifController::class, 'edit'])->name('tarifs.edit');
        Route::put('/evenements/{evenement}/tarifs/{tarif}', [TarifController::class, 'update'])->name('tarifs.update');
        Route::delete('/evenements/{evenement}/tarifs/{tarif}', [TarifController::class, 'destroy'])->name('tarifs.destroy');

        Route::get('/scan-codes', [EvenementController::class, 'scanCodesIndex'])->name('scan-codes.index');
        Route::post('/evenements/{evenement}/scan-codes', [EvenementController::class, 'genererCodeAcces'])->name('evenements.scan-codes.generate');
        Route::delete('/evenements/{evenement}/scan-codes/{scanAccessCode}', [EvenementController::class, 'supprimerCodeAcces'])->name('evenements.scan-codes.destroy');
        Route::post('/evenements/{evenement}/billetterie', [EvenementController::class, 'billetterie'])->name('evenements.billetterie');
        Route::post('/evenements/{evenement}/coparrainage', [EvenementController::class, 'toggleCoParrainage'])->name('evenements.coparrainage');
        Route::post('/evenements/{evenement}/jours/{jour}/capacite', [EvenementController::class, 'updateJourCapacite'])->name('evenements.jours.capacite');

        Route::prefix('agents')->name('agents.')->group(function () {
            Route::get('/', [AdminAgentController::class, 'index'])->name('index');
            Route::get('/scan', [AdminAgentController::class, 'listeScan'])->name('scan');
            Route::get('/creer', [AdminAgentController::class, 'create'])->name('create')->middleware('profil_verifie');
            Route::post('/', [AdminAgentController::class, 'store'])->name('store')->middleware('profil_verifie');
            Route::get('/{agent}/modifier', [AdminAgentController::class, 'edit'])->name('edit');
            Route::put('/{agent}', [AdminAgentController::class, 'update'])->name('update');
            Route::get('/{agent}', [AdminAgentController::class, 'show'])->name('show');
            Route::post('/{agent}/toggle-actif', [AdminAgentController::class, 'toggleActif'])->name('toggle-actif');
            Route::delete('/{agent}', [AdminAgentController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('agents-vente')->name('agents-vente.')->group(function () {
            Route::get('/', [AdminAgentVenteController::class, 'index'])->name('index');
            Route::get('/creer', [AdminAgentVenteController::class, 'create'])->name('create')->middleware('profil_verifie');
            Route::post('/', [AdminAgentVenteController::class, 'store'])->name('store')->middleware('profil_verifie');
            Route::get('/{agentVente}/modifier', [AdminAgentVenteController::class, 'edit'])->name('edit');
            Route::put('/{agentVente}', [AdminAgentVenteController::class, 'update'])->name('update');
            Route::get('/{agentVente}', [AdminAgentVenteController::class, 'show'])->name('show');
            Route::post('/{agentVente}/toggle-actif', [AdminAgentVenteController::class, 'toggleActif'])->name('toggle-actif');
            Route::delete('/{agentVente}', [AdminAgentVenteController::class, 'destroy'])->name('destroy');
            Route::get('/stats/{evenement}', [AdminAgentVenteController::class, 'statsEvenement'])->name('stats-evenement');
        });

        Route::get('/marketing', [MarketingController::class, 'index'])->name('marketing.index');
        Route::post('/marketing/commander', [MarketingController::class, 'commander'])->name('marketing.commander');
        Route::get('/marketing/paiement/{reference}', [MarketingController::class, 'checkout'])->name('marketing.checkout');

        Route::prefix('lots-physiques')->name('lots-physiques.')->group(function () {
            Route::get('/', [AdminLotPhysiqueController::class, 'index'])->name('index');
            Route::get('/generer', [AdminLotPhysiqueController::class, 'generer'])->name('generer');
            Route::get('/demander', [AdminLotPhysiqueController::class, 'demander'])->name('demander');
            Route::post('/commander', [AdminLotPhysiqueController::class, 'commander'])->name('commander');
            Route::get('/paiement/{reference}', [AdminLotPhysiqueController::class, 'checkout'])->name('checkout');
            Route::get('/{lot}/telecharger', [AdminLotPhysiqueController::class, 'download'])->name('download');
            Route::get('/{lot}/template', [AdminLotPhysiqueController::class, 'showTemplate'])->name('template');
            Route::post('/{lot}/template', [AdminLotPhysiqueController::class, 'saveTemplate'])->name('template.save');
            Route::get('/{lot}/apercu', [AdminLotPhysiqueController::class, 'previewTemplate'])->name('template.preview');
            Route::delete('/{lot}', [AdminLotPhysiqueController::class, 'destroy'])->name('destroy');
        });

        // Affiliation : affiliés et commissions de co-parrainage des événements
        Route::get('/affiliations', [AdminAffiliationController::class, 'index'])->name('affiliations.index');
    });

    Route::resource('tickets', TicketController::class);
    Route::post('/tickets/{ticket}/renvoyer', [TicketController::class, 'renvoyer'])->name('tickets.renvoyer');
    Route::post('/tickets/{ticket}/annuler', [TicketController::class, 'annuler'])->name('tickets.annuler');
    Route::get('/tickets/{ticket}/pdf', [TicketController::class, 'downloadPdf'])->name('tickets.pdf');
    Route::get('/tickets/export/csv', [TicketController::class, 'exportCsv'])->name('tickets.export-csv');

    Route::get('/scan', [ScanController::class, 'index'])->name('scan.index');
    Route::post('/scan/verifier', [ScanController::class, 'verifier'])->name('scan.verifier')->middleware('throttle:60,1');
    Route::post('/scan/access-code', [ScanController::class, 'verifierAccessCode'])->name('scan.access-code')->middleware('throttle:30,1');
    Route::get('/scan/clear', [ScanController::class, 'clearAccess'])->name('scan.clear');
    Route::get('/scan/historique', [ScanController::class, 'historiqueJson'])->name('scan.historique');

    Route::get('/statistiques', [StatistiqueController::class, 'index'])->name('statistiques.index');
    Route::get('/ventes-manuelles', [VenteManuelleController::class, 'create'])->name('ventes-manuelles.create');
    Route::post('/ventes-manuelles', [VenteManuelleController::class, 'store'])->name('ventes-manuelles.store');
    Route::post('/ventes-manuelles/tarifs', [VenteManuelleController::class, 'getTarifs'])->name('ventes-manuelles.tarifs');
    Route::post('/ventes-manuelles/verifier-code-promo', [VenteManuelleController::class, 'verifierCodePromo'])->name('ventes-manuelles.verifier-code-promo');
    Route::get('/rappels', [RappelController::class, 'index'])->name('rappels.index');
    Route::post('/rappels/envoyer', [RappelController::class, 'envoyer'])->name('rappels.envoyer');

    Route::prefix('admin/messages')->name('admin.messages.')->group(function () {
        Route::get('/', [MessageController::class, 'index'])->name('index');
        Route::get('/{message}', [MessageController::class, 'show'])->name('show');
        Route::post('/{message}/repondre', [MessageController::class, 'repondre'])->name('repondre');
        Route::delete('/{message}', [MessageController::class, 'destroy'])->name('destroy');
    });

    Route::post('/admin/demande-superadmin', [DemandeSuperAdminController::class, 'store'])
        ->name('demande-superadmin.store')
        ->middleware('throttle:5,10');

    Route::get('/admin/retraits', [RetraitController::class, 'index'])->name('admin.retraits.index');
    Route::post('/admin/retraits', [RetraitController::class, 'store'])->middleware('throttle:5,1')->name('admin.retraits.store');

    Route::prefix('admin/remboursements')->name('admin.remboursements.')->group(function () {
        Route::get('/', [RemboursementController::class, 'index'])->name('index');
        Route::post('/demander', [RemboursementController::class, 'demander'])->name('demander');
    });
    Route::post('/tickets/{ticket}/annuler-remboursement', [RemboursementController::class, 'annulerRemboursement'])->name('tickets.annuler-remboursement');

    Route::get('/admin/codes-promos', [CodePromoController::class, 'globalIndex'])->name('admin.codes-promos.index');
    Route::get('/admin/codes-promos/creer', [CodePromoController::class, 'create'])->name('admin.codes-promos.create');
    Route::post('/admin/codes-promos', [CodePromoController::class, 'store'])->name('admin.codes-promos.store');
    Route::delete('/admin/codes-promos/{codePromo}', [CodePromoController::class, 'destroy'])->name('admin.codes-promos.destroy');
    Route::get('/admin/codes-promos/export', [CodePromoController::class, 'export'])->name('admin.codes-promos.export');
});
