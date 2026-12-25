<?php

namespace App\Http\Controllers\Admin;

use App\Services\CommissionPhysique;
use App\Http\Controllers\Controller;
use App\Models\Evenement;
use App\Models\LotPhysique;
use App\Models\Message;
use App\Services\LotAutoService;
use App\Services\ReservationLotPhysiqueService;
use App\Support\UploadError;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DemandeSuperAdminController extends Controller
{
    public const OBJETS = [
        'ticket_physique' => 'Ticket physique (QR Code)',
        'reduction_commission' => 'Réduction Commission',
        'augmentation_agents' => 'Augmentation des agents',
        'evenement_a_la_une' => 'Événement à la une',
        'probleme_technique' => 'Problème technique',
        'booster_promouvoir' => 'Booster ou promouvoir un événement',
    ];

    // Objet complet stocké en base pour les demandes de campagnes marketing ciblées
    public const OBJET_CAMPAGNE = '[Demande] Booster ou promouvoir un événement';

    // Publics ciblés disponibles pour une campagne marketing
    public const PERSONAS = [
        'tous' => 'Tous publics',
        'jeunes' => 'Étudiants / jeunes',
        'professionnels' => 'Professionnels',
        'local' => 'Public local de la ville',
        'fideles' => 'Fidèles de l\'organisateur',
    ];

    // Canaux de diffusion souhaités pour une campagne marketing
    public const CANAUX = [
        'site' => 'Mise en avant sur le site (une / bannière)',
        'newsletter' => 'Newsletter PaxEvent',
        'reseaux' => 'Réseaux sociaux',
        'whatsapp' => 'WhatsApp / SMS',
        'mixte' => 'Mixte',
    ];

    // Enregistre une demande de l'organisateur vers le super admin (notification système)
    public function store(Request $request)
    {
        $validated = $request->validate([
            'objet' => 'required|string|in:'.implode(',', array_keys(self::OBJETS)),
            'evenement_id' => 'nullable|integer|exists:evenement,id',
            'message' => 'nullable|string|max:2000',
            'commission_pourcentage' => 'nullable|numeric|min:0|max:100',
            'quantites' => 'nullable|array',
            'quantites.*' => 'nullable|integer|min:0|max:5000',
            'avec_impression' => 'nullable|boolean',
            'cible_persona' => ['nullable', 'in:'.implode(',', array_keys(self::PERSONAS))],
            'canal_souhaite' => ['nullable', 'in:'.implode(',', array_keys(self::CANAUX))],
        ]);

        $user = $request->user();
        $objet = self::OBJETS[$validated['objet']];
        $evenement = null;

        // Une campagne marketing ciblée concerne forcément un événement
        if ($objet === self::OBJETS['booster_promouvoir'] && empty($validated['evenement_id'])) {
            return back()->withInput($request->input())
                ->withErrors(['evenement_id' => 'Sélectionnez l\'événement que vous souhaitez booster ou promouvoir.']);
        }

        if (! empty($validated['evenement_id'])) {
            $evenement = Evenement::where('user_id', $user->id)->findOrFail($validated['evenement_id']);

            // Règle métier : demandes possibles tant que l'événement n'est pas
            // terminé (20 h après le début de sa dernière session)
            if ($evenement->evenementPasse()) {
                return back()->withInput($request->input())
                    ->withErrors(['evenement_id' => 'Cet événement est déjà passé : les demandes le concernant ne sont plus possibles.']);
            }
        }

        $message = trim((string) ($validated['message'] ?? ''));

        // Demande de QR codes : template fourni dans le formulaire, puis paiement de la commission
        if ($objet === self::OBJETS['ticket_physique']) {
            return $this->demanderQrCodes($user, $evenement, $message, $validated, $request);
        }

        $tarifsNoms = $evenement ? $evenement->tarifs()->pluck('nom', 'id')->all() : null;

        $message = self::formaterMessage($objet, $message, $tarifsNoms, $validated);

        Message::create([
            'user_id' => null, // Notification système visible côté super admin
            'evenement_id' => $evenement?->id,
            'nom_complet' => $user->nom,
            'email' => $user->email,
            'telephone' => $user->telephone,
            'objet' => '[Demande] '.$objet,
            'message' => $message,
            'lu' => false,
        ]);

        // Notifie la boîte support technique par email
        $this->notifierSupport($user, $objet, $message, $evenement);

        return back()->with('success', 'Votre demande a été envoyée à l\'équipe PaxEvent. Vous serez notifié(e) de la suite.');
    }

    // Demande de QR codes : le template est fourni dans le formulaire, puis l'organisateur
    // règle la commission. Le super admin n'est notifié qu'une fois le paiement confirmé.
    private function demanderQrCodes($user, ?Evenement $evenement, string $message, array $validated, Request $request)
    {
        $objet = self::OBJETS['ticket_physique'];
        $avecImpression = $request->boolean('avec_impression');

        if (! $evenement) {
            return back()->withInput($request->input())
                ->withErrors(['evenement_id' => 'Sélectionnez l\'événement concerné par votre demande de QR codes.']);
        }

        $lignes = [];
        foreach ((array) ($validated['quantites'] ?? []) as $tarifId => $qte) {
            $qte = (int) $qte;
            if ($qte <= 0) {
                continue;
            }

            $tarif = $evenement->tarifs()->where('statut', 'actif')->where('id', $tarifId)->first();
            if (! $tarif) {
                return back()->withInput($request->input())
                    ->withErrors(['quantites' => 'Un tarif sélectionné n\'est plus disponible.']);
            }

            $lignes[] = ['tarif' => $tarif, 'quantite' => $qte];
        }

        if (empty($lignes)) {
            return back()->withInput($request->input())
                ->withErrors(['quantites' => 'Indiquez au moins une quantité de QR codes.']);
        }

        $configs = $this->validerTemplateDemande($request);
        if ($configs === null) {
            return back()->withInput($request->input())
                ->withErrors(['formats' => 'Les dimensions personnalisées doivent être comprises entre 30 et 200 mm.']);
        }

        $tarifsNoms = $evenement->tarifs()->pluck('nom', 'id')->all();
        $message = self::formaterMessage($objet, $message, $tarifsNoms, $validated);
        $reference = LotPhysique::PREFIXE_DEMANDE.strtoupper(Str::random(10));

        // Un visuel par type sélectionné, ou un seul visuel partagé.
        $templates = [];
        if ($configs['meme_image']) {
            $chemin = 'lot-templates/demande_'.$reference.'.png';
            $request->file('template_image')->storeAs('', $chemin, 'public');
            foreach ($configs['formats'] as $config) {
                $templates[$config['format']] = $chemin;
            }
        } else {
            foreach ($configs['formats'] as $config) {
                $chemin = 'lot-templates/demande_'.$reference.'_'.$config['format'].'.png';
                $request->file($config['champ'])->storeAs('', $chemin, 'public');
                $templates[$config['format']] = $chemin;
            }
        }

        $nouvelleRegle = $evenement->commissionNouvelleRegle();
        $aOverride = $user->commission_physique !== null;
        $tauxPhysique = $aOverride ? (float) $user->commission_physique : CommissionPhysique::tauxInitial($evenement);
        $dejaGeneres = $nouvelleRegle ? CommissionPhysique::dejaGeneres($evenement->id) : 0;

        $total = DB::transaction(function () use ($lignes, $evenement, $user, $reference, $configs, $templates, $tauxPhysique, $nouvelleRegle, $avecImpression, &$dejaGeneres) {
            $total = 0;
            $lots = collect();

            foreach ($configs['formats'] as $config) {
                $details = $config['format'] === LotPhysique::FORMAT_CUSTOM
                    ? (LotPhysique::formatPersonnalise((float) $config['largeur_personnalisee'], (float) $config['hauteur_personnalisee'])
                        ?? LotPhysique::FORMATS[$config['format']])
                    : LotPhysique::FORMATS[$config['format']];

                foreach ($lignes as $ligne) {
                    $prixUnitaire = (float) $ligne['tarif']->prix;
                    if ($nouvelleRegle) {
                        $calcul = CommissionPhysique::pourLot($dejaGeneres, (int) $ligne['quantite'], $prixUnitaire);
                        $dejaGeneres += (int) $ligne['quantite'];
                    } else {
                        $calcul = [
                            'montant' => round($prixUnitaire * ($tauxPhysique / 100) * $ligne['quantite'], 2),
                            'taux_effectif' => $tauxPhysique,
                            'tranches' => null,
                        ];
                    }
                    $commission = $calcul['montant'];
                    $impression = $avecImpression
                        ? CommissionPhysique::coutImpression($config['format'], $details, (int) $ligne['quantite'])
                        : 0;
                    $total += $commission + $impression;

                    $lots->push(LotPhysique::create([
                        'user_id' => $user->id,
                        'evenement_id' => $evenement->id,
                        'tarif_id' => $ligne['tarif']->id,
                        'commission_pourcentage' => $calcul['taux_effectif'],
                        'commission_tranches' => $calcul['tranches'],
                        'commission_capacite_reference' => $evenement->capacite,
                        'commission_provisoire' => false,
                        'nom' => mb_substr('QR Code - '.$ligne['tarif']->nom.' - '.$details['label'], 0, 100),
                        'quantite' => $ligne['quantite'],
                        'statut' => LotPhysique::STATUT_ATTENTE_PAIEMENT,
                        'auto_genere' => false,
                        'montant_commission' => $commission,
                        'montant_impression' => $impression,
                        'email_reception' => $user->email,
                        'reference_paiement' => $reference,
                        'template_path' => $templates[$config['format']],
                        'format' => $config['format'],
                        'largeur_personnalisee' => $config['largeur_personnalisee'],
                        'hauteur_personnalisee' => $config['hauteur_personnalisee'],
                    ]));
                }
            }

            app(ReservationLotPhysiqueService::class)->reserver($evenement, $lots);

            return $total;
        });

    // Commande gratuite (tarifs à 0 F) : la demande est considered payée immédiatement
        if ($total <= 0) {
            $lots = LotPhysique::where('reference_paiement', $reference)->get();
            LotAutoService::confirmerLots($lots, 'GRATUIT-'.$reference);
            LotAutoService::notifierPaiementAccepte($lots);

            return redirect()->route('admin.lots-physiques.index')
                ->with('success', 'Votre demande a été envoyée. Le super admin génère vos QR codes et vous les transmettra.');
        }

        return redirect()->route('admin.lots-physiques.checkout', $reference)
            ->with('success', 'Votre demande est enregistrée. Réglez la commission pour lancer la génération de vos QR codes.');
    }

    // Template de la demande : image PNG du ticket + format (obligatoire, fourni dès la demande)
    /**
     * Valide un ou plusieurs types de tickets, chacun avec son visuel PNG.
     * Le formulaire historique (modal) envoie encore `format` + `template_image` :
     * il reste accepté comme un cas à un seul type.
     */
    private function validerTemplateDemande(Request $request): ?array
    {
        $formats = $request->input('formats', []);
        if (! is_array($formats)) {
            $formats = [];
        }
        if (empty($formats) && $request->filled('format')) {
            $formats = [$request->input('format')];
        }
        $formats = array_values(array_unique(array_filter($formats)));

        if (empty($formats)) {
            throw ValidationException::withMessages(['formats' => 'Choisissez au moins un type de ticket.']);
        }

        $autorises = array_keys(LotPhysique::FORMATS);
        foreach ($formats as $format) {
            if (! in_array($format, $autorises, true)) {
                throw ValidationException::withMessages(['formats' => 'Type de ticket invalide : '.$format]);
            }
        }

        $memeImage = $request->boolean('meme_image');
        $configs = [];

        foreach ($formats as $formatCle) {
            $champ = $memeImage ? 'template_image' : 'templates.'.$formatCle;

            if ($erreur = UploadError::pour($request, $champ)) {
                throw ValidationException::withMessages([$champ => $erreur]);
            }

            $request->validate([
                $champ => ['required', 'image', 'mimes:png', 'max:'.LotPhysique::TAILLE_MAX_TEMPLATE_KO],
            ], [
                $champ.'.required' => 'Veuillez joindre l\'image du type '.LotPhysique::FORMATS[$formatCle]['label'].'.',
                $champ.'.image' => 'Le fichier doit être une image.',
                $champ.'.mimes' => 'Format accepté : PNG uniquement.',
                $champ.'.max' => 'L\'image ne doit pas dépasser 10 Mo.',
            ]);

            $fichier = $request->file($champ);
            if (! $fichier
                || strtolower($fichier->getClientOriginalExtension()) !== 'png'
                || $fichier->getMimeType() !== 'image/png'
                || $fichier->getSize() > LotPhysique::TAILLE_MAX_TEMPLATE_OCTETS) {
                throw ValidationException::withMessages([
                    $champ => 'Image invalide : PNG uniquement, 10 Mo maximum.',
                ]);
            }

            $largeur = null;
            $hauteur = null;

            if ($formatCle === LotPhysique::FORMAT_CUSTOM) {
                $request->validate([
                    'largeur_personnalisee' => 'required|numeric|min:20|max:289',
                    'hauteur_personnalisee' => 'required|numeric|min:20|max:289',
                ], [
                    'largeur_personnalisee.required' => 'Renseignez la largeur de votre ticket (mm).',
                    'hauteur_personnalisee.required' => 'Renseignez la hauteur de votre ticket (mm).',
                ]);

                if (! LotPhysique::tientSurA4((float) $request->input('largeur_personnalisee'), (float) $request->input('hauteur_personnalisee'))) {
                    throw ValidationException::withMessages([
                        'largeur_personnalisee' => 'Ce ticket est plus grand qu\'une feuille A4 (28,9 × 20,2 cm au maximum, marges comprises).',
                    ]);
                }

                if (LotPhysique::formatPersonnalise((float) $request->input('largeur_personnalisee'), (float) $request->input('hauteur_personnalisee')) === null) {
                    return null;
                }

                $largeur = round((float) $request->input('largeur_personnalisee'), 1);
                $hauteur = round((float) $request->input('hauteur_personnalisee'), 1);
            }

            $configs[] = [
                'format' => $formatCle,
                'champ' => $champ,
                'largeur_personnalisee' => $largeur,
                'hauteur_personnalisee' => $hauteur,
            ];
        }

        return ['formats' => $configs, 'meme_image' => $memeImage];
    }

    // Envoie un email de notification à la boîte support technique
    protected function notifierSupport($user, string $objet, string $message, ?Evenement $evenement): void
    {
        $supportEmail = config('mail.support_address');

        if (! $supportEmail) {
            return;
        }

        Mail::mailer('support')->send('emails.message-paxevent', ['lien' => route('superadmin.dashboard'), 'texte' =>
            "Nouvelle demande depuis le tableau de bord organisateur :\n\n".
            "De : {$user->nom} ({$user->email})\n".
            ($user->telephone ? "Téléphone : {$user->telephone}\n" : '').
            ($evenement ? "Événement : {$evenement->titre}\n" : '').
            "Objet : {$objet}\n\n".
            "Message :\n{$message}\n\n".
            'Connectez-vous au super dashboard pour y répondre.'],
            function ($mail) use ($supportEmail, $objet) {
                $mail->to($supportEmail)
                    ->subject($objet.' — PaxEvent');
            }
        );
    }

    // Préfixe le message avec le détail structuré de la demande (quantités par tarif, commission)
    public static function formaterMessage(string $objet, string $message, ?array $tarifsNoms, array $donnees): string
    {
        // Détail des quantités par tarif (demande « Ticket physique »)
        if ($objet === self::OBJETS['ticket_physique'] && ! empty($donnees['quantites']) && $tarifsNoms) {
            $lignes = [];
            foreach ($donnees['quantites'] as $tarifId => $qte) {
                if ($qte === null || (int) $qte <= 0) {
                    continue;
                }
                $nomTarif = $tarifsNoms[(string) $tarifId] ?? null;
                if ($nomTarif !== null) {
                    $lignes[] = "• {$nomTarif} : {$qte} ticket(s)";
                }
            }
            if (! empty($lignes)) {
                $message = "Quantités demandées :\n".implode("\n", $lignes)."\n\n".$message;
            }
        }

        // Détail du pourcentage de commission demandé (demande « Réduction Commission »)
        if ($objet === self::OBJETS['reduction_commission']
            && isset($donnees['commission_pourcentage'])
            && $donnees['commission_pourcentage'] !== null
            && $donnees['commission_pourcentage'] !== '') {
            $message = "Commission demandée : {$donnees['commission_pourcentage']} %\n\n".$message;
        }

        // Détail de la campagne marketing ciblée (demande « Booster ou promouvoir un événement »)
        if ($objet === self::OBJETS['booster_promouvoir']) {
            $lignes = [];
            if (! empty($donnees['cible_persona']) && isset(self::PERSONAS[$donnees['cible_persona']])) {
                $lignes[] = 'Public ciblé : '.self::PERSONAS[$donnees['cible_persona']];
            }
            if (! empty($donnees['canal_souhaite']) && isset(self::CANAUX[$donnees['canal_souhaite']])) {
                $lignes[] = 'Canal souhaité : '.self::CANAUX[$donnees['canal_souhaite']];
            }
            if (! empty($lignes)) {
                $message = implode("\n", $lignes)."\n\n".$message;
            }
        }

        return $message;
    }
}
