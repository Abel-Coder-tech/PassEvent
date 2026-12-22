@extends('layouts.public')

@section('title', $evenement->titre . ' — PaxEvent')
@section('description', Str::limit(trim((string) $evenement->description) ?: __('Consultez les détails de cet événement sur PaxEvent.'), 160))
@section('og_title', $evenement->titre)
@php
    $datesPartage = $evenement->dates->isNotEmpty()
        ? $evenement->dates->map(fn ($date) => $date->date_debut->isoFormat('D MMM YYYY'))->unique()->implode(', ')
        : $evenement->date_event?->isoFormat('D MMM YYYY');
    $descriptionPartage = Str::limit(implode(' · ', array_filter([
        $evenement->categorie ? ucfirst($evenement->categorie) : null,
        $datesPartage,
        $evenement->lieu,
        $evenement->description ? Str::squish(strip_tags($evenement->description)) : null,
    ])), 160);
@endphp
@section('og_description', $descriptionPartage ?: __(':action pour :titre sur PaxEvent.', ['action' => Str::ucfirst($evenement->getTextes()['acheter']), 'titre' => $evenement->titre]))
@section('og_url', route('evenements.public.show', $evenement))
@section('og_image', $evenement->image ? asset('storage/' . $evenement->image) : asset('images/og-image.png'))
@section('og_image_alt', $evenement->titre)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('evenements.public') }}">{{ __("Événements") }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ Str::limit($evenement->titre, 40) }}</li>
@endsection

@section('content')
@php
    $placesRestantes = $placesRestantes ?? max(0, $evenement->capacite - $evenement->quota_vendu);
    $placesRestantesTotales = $placesRestantesTotales ?? $placesRestantes;
    $estComplet = $estComplet ?? $placesRestantes <= 0;
    $remplissage = (int) round($evenement->tauxRemplissage());
    $textes = $evenement->getTextes();
    $multiJour = $evenement->estMultiJour();
    $vignette = $evenement->vignetteDate();
    // Part des frais de service payée par l'acheteur, annoncée avant le paiement
    $partFrais = \App\Services\CommissionAcheteur::partAcheteur($evenement);
    $nbJours = max(1, $evenement->dates->count());
    $fmtPrix = fn ($prix) => (float) $prix <= 0 ? __('Gratuit') : number_format((float) $prix, 0, ',', ' ').' F';
    $organisateur = $evenement->user;
    $organisateurVerifie = (bool) ($organisateur?->profilVerifie() ?? false);
    $orgNom = $organisateur?->nomPublic() ?: __('Organisateur');
    $orgInitiales = $organisateur?->initialesPubliques() ?: 'PAX';
    $orgRole = $organisateur?->type_libelle ?: ($organisateur?->organisation ?: __('Organisateur'));

    // Lignes du formulaire d'achat : un tarif par jour (multijours) ou les
    // tarifs de l'événement (un jour), puis les packs valables tous les jours.
    $lignesAchat = $tarifs->map(function ($tarif) use ($evenement, $multiJour, $nbJours, $fmtPrix) {
        // stockRestant() tient compte des billets actifs, y compris les billets
        // physiques des lots plateforme et les réservations non expirées.
        $stock = $tarif->stockRestant();
        $pack = $multiJour && $tarif->evenement_date_id === null;

        return [
            'id' => $tarif->id,
            'nom' => $tarif->nom,
            'sous' => $tarif->jour?->date_debut?->isoFormat('D MMM'),
            'heure' => $tarif->jour?->date_debut?->format('H:i'),
            'prix' => (float) $tarif->prix,
            'prixLabel' => $fmtPrix($tarif->prix),
            'duree' => $pack ? __(':n jours', ['n' => $nbJours]) : null,
            'restantes' => max(0, min($evenement->placesRestantesPourTarif($tarif), $stock)),
            'pack' => $pack,
            'vip' => $pack && \App\Models\Evenement::estPackVip($tarif),
            'economie' => $pack ? $evenement->economiePack($tarif) : null,
            'ordre' => $tarif->jour?->date_debut?->timestamp ?? 0,
        ];
    });
    $lignesJours = $lignesAchat->reject(fn ($ligne) => $ligne['pack'])->sortBy('ordre')->values();
    $lignesPacks = $lignesAchat->filter(fn ($ligne) => $ligne['pack'])->values();
    // Tarifs complets regroupés en bas, avec leur bouton « Liste d'attente »
    $lignesComplets = $lignesJours->merge($lignesPacks)->filter(fn ($ligne) => $ligne['restantes'] <= 0)->values();
    $lignesJours = $lignesJours->filter(fn ($ligne) => $ligne['restantes'] > 0)->values();
    $lignesPacks = $lignesPacks->filter(fn ($ligne) => $ligne['restantes'] > 0)->values();
    $quantitesInitiales = collect(old('lignes', []))->map(fn ($q) => (int) $q)->filter()->all();

    $autresEvenements = App\Models\Evenement::query()
        ->where('statut', 'publié')
        ->where('date_event', '>=', now())
        ->where('id', '!=', $evenement->id)
        ->orderBy('date_event', 'asc')
        ->limit(2)
        ->get();
@endphp

<div class="show-event">
    {{-- En-tête : même carte que le récapitulatif d'achat (titre et infos sur l'image), tout le contenu est dans la carte --}}
    <div class="container">
        <div class="show-entete">
            <div class="show-entete-image">
                <div class="show-entete-fond" @if($evenement->image) style="background-image:linear-gradient(90deg,rgba(33,28,49,.75) 0%,rgba(33,28,49,.3) 40%,rgba(33,28,49,0) 70%),linear-gradient(180deg,rgba(33,28,49,.1) 0%,rgba(33,28,49,.45) 45%,rgba(33,28,49,.96) 100%),url('{{ asset('storage/' . $evenement->image) }}');" @endif aria-hidden="true"></div>
                <div class="show-coin">
                @if($organisateurVerifie)
                    {{-- Mobile : badge tout en haut à droite, à côté de la date --}}
                    <span class="show-verified-badge show-verified-coin d-lg-none" title="{{ __('Profil et pièces justificatives validés par PaxEvent') }}">
                        <i class="bi bi-patch-check-fill" aria-hidden="true"></i> {{ __('Organisateur vérifié') }}
                    </span>
                @endif
                @if($evenement->image)
                    {{-- Affiche encadrée, par-dessus le fond --}}
                    <img class="show-affiche" src="{{ asset('storage/' . $evenement->image) }}" alt="{{ $evenement->titre }}" onerror="this.remove()">
                @endif
                @if($vignette)
                    <div class="show-date">
                        <span class="show-date-jour">{{ $vignette['jour'] }}</span>
                        <span class="show-date-mois">{{ $vignette['mois'] }}</span>
                        @if($vignette['detail'])
                            <span class="show-date-detail">{{ $vignette['detail'] }}</span>
                        @endif
                    </div>
                @endif
                </div>
                {{-- Texte de l'en-tête : colonne à part, l'affiche ne peut plus le recouvrir --}}
                <div class="show-entete-texte">
                @if($organisateurVerifie)
                    <span class="show-verified-badge d-none d-lg-inline-flex" title="{{ __('Profil et pièces justificatives validés par PaxEvent') }}">
                        <i class="bi bi-patch-check-fill" aria-hidden="true"></i> {{ __('Organisateur vérifié') }}
                    </span>
                @endif
                @if($evenement->categorie)
                    <div class="show-kicker">{{ __(ucfirst($evenement->categorie)) }}</div>
                @endif
                <h1 class="show-title">{{ $evenement->titre }}</h1>
                <div class="show-meta">
                    @if($periode = $evenement->periodeTexte())
                        <span><i class="bi bi-calendar3"></i> {{ $periode }}</span>
                    @endif
                    @if($heure = $evenement->heureTexte())
                        <span><i class="bi bi-clock"></i> {{ $heure }}</span>
                    @endif
                    <span title="{{ $evenement->lieu }}"><i class="bi bi-geo-alt"></i> {{ $evenement->lieu }}</span>
                    @if($evenementPasse ?? false)
                        @if($bilan = $evenement->bilanVentes())
                            <span><i class="bi bi-people"></i> {{ $bilan }}</span>
                        @endif
                    @elseif(!$estComplet)
                        <span><i class="bi bi-people"></i> {{ $evenement->libellePlaces() }}</span>
                    @endif
                </div>
                </div>
            </div>

            @if($evenement->image)
                {{-- Mobile : affiche entière sous l'en-tête (ancien design modernisé) --}}
                <div class="show-affiche-mobile d-lg-none">
                    <img src="{{ asset('storage/' . $evenement->image) }}" alt="{{ $evenement->titre }}" loading="eager" onerror="this.parentElement.remove()">
                </div>
            @endif

            {{-- Emplacement de la barre d'achat mobile, juste après l'image --}}
            <div class="achat-emplacement d-lg-none" id="barreEmplacement"></div>

            <div class="show-entete-corps">
        <div class="row g-0">
            <!-- Colonne gauche : Description + Achat -->
            <div class="col-lg-8 show-event-content">

                @if($evenement->co_parrainage_actif && !$evenement->gratuit)
                    <div class="d-lg-none mb-3" style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;background:linear-gradient(90deg,rgba(254,213,20,0.12),rgba(84,38,128,0.08));border:1px solid rgba(254,213,20,0.5);border-radius:12px;padding:0.55rem 0.7rem;">
                        <div style="display:flex;align-items:center;gap:0.5rem;min-width:0;">
                            <div style="width:32px;height:32px;border-radius:9px;background:linear-gradient(135deg,#542680,#9972B0);color:#fff;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:0.9rem;"><i class="bi bi-share-fill"></i></div>
                            <div style="min-width:0;">
                                <div style="font-weight:700;font-size:0.8rem;color:#211C31;line-height:1.1;">{{ __("Co-parrainage activé") }}</div>
                                <div style="font-size:0.72rem;color:#6c757d;line-height:1.1;">{{ rtrim(rtrim(number_format($evenement->tauxNetAffilie(), 2, ',', ' '), '0'), ',') }} % / {{ __('billet') }}</div>
                            </div>
                        </div>
                        <a href="{{ auth('affiliate')->check() ? route('affiliate.liens') : route('affiliate.register') }}" style="display:inline-flex;align-items:center;gap:0.3rem;padding:0.38rem 0.6rem;border-radius:8px;background:linear-gradient(135deg,#542680,#9972B0);color:#fff;text-decoration:none;font-weight:700;font-size:0.72rem;white-space:nowrap;flex-shrink:0;">
                            <i class="bi bi-person-plus-fill"></i> {{ __("Devenir affilié") }}
                        </a>
                    </div>
                @endif

                <!-- Description (masquée si l'organisateur n'en a pas saisi) -->
                @if(filled($evenement->description))
                    <div class="show-card show-card-left">
                        <h5 class="show-card-title">{{ __("Description") }}</h5>
                        <p class="show-card-text show-desc" id="show-desc">{{ $evenement->description }}</p>
                        <button type="button" class="show-desc-toggle d-none" id="show-desc-toggle" aria-controls="show-desc" aria-expanded="false">
                            <span>{{ __("Lire plus") }}</span>
                        </button>
                    </div>
                @endif

                <!-- Achat -->
                <div class="show-purchase-wrap" id="reserver">
                    @if($evenementPasse ?? false)
                        <div class="show-card text-center py-4">
                            <div class="show-lock-icon" style="background:#eef0f2;color:#6c757d;"><i class="bi bi-check-lg"></i></div>
                            <h5 style="font-weight:700; margin-bottom:0.25rem;">{{ __('Événement terminé') }}</h5>
                            <p class="show-card-text mb-2">{{ __('Merci à tous ceux qui étaient là !') }}</p>
                            @if($bilan = $evenement->bilanVentes())
                                <p class="show-bilan"><i class="bi bi-people-fill me-2"></i>{{ $bilan }}</p>
                            @endif
                            <a href="{{ route('evenements.public') }}" class="show-btn-suite">{{ __('Voir les prochains événements') }} <i class="bi bi-arrow-right ms-1"></i></a>
                        </div>
                    @elseif($venteCloturee ?? false)
                        <div class="show-card text-center py-4">
                            <div class="show-lock-icon"><i class="bi bi-lock-fill"></i></div>
                            <h5 style="color:var(--danger); font-weight:700; margin-bottom:0.25rem;">{{ $textes['cloturee'] }}</h5>
                            <p class="show-card-text mb-0">
                                @if($evenementPasse ?? false)
                                    {{ __("Cet événement a déjà eu lieu.") }}
                                @else
                                    {{ $textes['type'] === 'spectacle' ? __('Les ventes sont clôturées pour cet événement.') : __('Les inscriptions sont clôturées pour cet événement.') }}
                                @endif
                            </p>
                        </div>
                    @elseif($billetteriePasOuverte ?? false)
                        <div class="show-card">
                            <div class="text-center py-2">
                                <div class="show-lock-icon" style="color:#8a8493;"><i class="bi bi-clock"></i></div>
                                <h5 style="color:#6b6474; font-weight:700; margin-bottom:0.25rem;">{{ __("Billetterie bientôt ouverte") }}</h5>
                                <p class="show-card-text mb-0">
                                    {{ $textes['type'] === 'spectacle' ? __('Les billets ne sont pas encore en vente.') : __('Les inscriptions ne sont pas encore ouvertes.') }}
                                    @if($evenement->billetterie_ouvre_le)
                                        {{ __('Revenez le :date.', ['date' => $evenement->billetterie_ouvre_le->format('d/m/Y')]) }}
                                    @else
                                        {{ __("Revenez bientôt.") }}
                                    @endif
                                </p>
                            </div>
                            {{-- Me prévenir : un email suffit, envoi automatique à l'ouverture --}}
                            <div class="alerte-ouverture" id="alerteOuverture">
                                <button type="button" class="show-btn show-btn-primary" id="btnMePrevenir">
                                    <i class="bi bi-bell me-2"></i> {{ __("Me prévenir à l'ouverture") }}
                                </button>
                                <form class="alerte-form" id="formMePrevenir" action="{{ route('evenements.me-prevenir', $evenement) }}" method="POST" hidden>
                                    @csrf
                                    <input type="email" name="email" class="show-input" placeholder="{{ __('votre@email.com') }}" required autocomplete="email" aria-label="{{ __('Votre email') }}">
                                    <button type="submit" class="show-btn show-btn-primary">{{ __("Valider") }}</button>
                                </form>
                                <p class="alerte-retour" id="retourMePrevenir" role="status" hidden></p>
                            </div>
                        </div>
                    @else
                    <div class="show-card">
                        @if($evenement->gratuit)
                        <div class="show-ticket-header">
                            <div class="show-ticket-icon"><i class="bi bi-ticket-perforated"></i></div>
                            <div>
                                <h5 class="fw-bold mb-0">{{ $textes['participer_gratuit'] }}</h5>
                                <small class="text-muted">{{ $evenement->libellePlaces() }}</small>
                            </div>
                        </div>
                        <form action="{{ route('evenements.achat', $evenement) }}" method="POST">
                            @csrf
                            <input type="hidden" name="gratuit" value="1">
                            <input type="hidden" name="quantite" id="hiddenQuantiteG" value="1">
                            <div class="mb-3">
                                <label class="show-label">{{ __("Nombre de places") }}</label>
                                <div class="show-qty">
                                    <button type="button" id="qtyMinusG">-</button>
                                    <input type="number" id="quantiteInputG" value="1" min="1" max="{{ max(1, $placesRestantes) }}" readonly>
                                    <button type="button" id="qtyPlusG">+</button>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="show-label">{{ __('Prénom et Nom') }} <span class="text-danger">*</span></label>
                                <input type="text" class="show-input" name="nom_acheteur" value="{{ old('nom_acheteur') }}" placeholder="{{ __('Ex : Kofi Mensah') }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="show-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="show-input" name="email_acheteur" value="{{ old('email_acheteur') }}" placeholder="{{ __('votre@email.com') }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="show-label">{{ __('N° WhatsApp') }} <span class="text-danger">*</span></label>
                                <input type="tel" class="show-input" name="whatsapp_acheteur" value="{{ old('whatsapp_acheteur') }}" placeholder="+229 XX XX XX XX" required>
                            </div>
                            <div class="show-total">
                                <span class="fw-bold">{{ $textes['billet_pluriel'] }}</span>
                                <span class="show-total-price">{{ __("Gratuit") }}</span>
                            </div>
                            <button type="submit" class="show-btn show-btn-primary" {{ $estComplet ? 'disabled' : '' }}>
                                <i class="bi bi-check-circle me-2"></i> {{ $textes['acheter'] }}
                            </button>
                            <p class="show-secure"><i class="bi bi-check-circle me-1" style="color:var(--violet);"></i> {{ __('Réservation gratuite — Ticket PDF reçu par email') }}</p>
                        </form>
                        @else
                        <form action="{{ route('evenements.achat', $evenement) }}" method="POST" id="formAchat" novalidate>
                            @csrf

                            <div class="show-ticket-header">
                                <div class="show-ticket-icon"><i class="bi bi-ticket-perforated"></i></div>
                                <div>
                                    <h5 class="fw-bold mb-0">{{ $textes['acheter'] }}</h5>
                                    <small class="text-muted">{{ $evenement->libellePlaces() }}</small>
                                </div>
                            </div>

                            <label class="show-label">{{ __("Choisissez vos billets") }}</label>
                            @if($lignesAchat->isEmpty())
                                <div class="alert alert-danger py-2" style="font-size:0.85rem;">{{ __("Aucun tarif disponible") }}</div>
                            @endif

                            @foreach(['' => $lignesJours, 'Packs' => $lignesPacks, 'Complets' => $lignesComplets] as $titreGroupe => $groupe)
                                @if($groupe->isNotEmpty() && $titreGroupe !== '')
                                    <div class="achat-section" @if($lignesJours->isEmpty() && ($titreGroupe === 'Packs' || $lignesPacks->isEmpty())) style="margin-top:0;" @endif>{{ __($titreGroupe) }}</div>
                                @endif
                                @foreach($groupe as $ligne)
                                    <div class="achat-ligne {{ $ligne['pack'] ? 'achat-pack' : '' }} {{ $ligne['vip'] ? 'achat-vip' : '' }}"
                                         data-tarif="{{ $ligne['id'] }}" data-prix="{{ $ligne['prix'] }}" data-max="{{ $ligne['restantes'] }}" data-nom="{{ $ligne['nom'] }}">
                                        <div class="achat-info">
                                            <div class="achat-l1"><span class="achat-nom">{{ $ligne['nom'] }}</span> <span class="achat-sep">·</span> <span class="achat-montant">{{ $ligne['prixLabel'] }}</span></div>
                                            @if($ligne['duree'] || $ligne['economie'] || $ligne['restantes'] <= 0)
                                                <div class="achat-l2">
                                                    @if($ligne['duree'])<span class="achat-duree">{{ $ligne['duree'] }}</span>@endif
                                                    @if($ligne['duree'] && $ligne['economie'])<span class="achat-sep">·</span>@endif
                                                    @if($ligne['economie'])<span class="achat-eco" style="margin:0 .2rem 0 0;">{{ __('Économisez :montant F', ['montant' => number_format($ligne['economie'], 0, ',', ' ')]) }}</span>@endif
                                                    @if($ligne['restantes'] <= 0)<span class="achat-complet">{{ __("Épuisé") }}</span>@endif
                                                </div>
                                            @endif
                                        </div>
                                        @if($ligne['restantes'] > 0)
                                            <div class="achat-step">
                                                <button type="button" data-moins aria-label="{{ __('Retirer un billet :nom', ['nom' => $ligne['nom']]) }}">−</button>
                                                <span data-qte aria-live="polite">0</span>
                                                <button type="button" data-plus aria-label="{{ __('Ajouter un billet :nom', ['nom' => $ligne['nom']]) }}">+</button>
                                            </div>
                                        @else
                                            <button type="button" class="achat-attente" data-attente data-bs-toggle="modal" data-bs-target="#modalListeAttente">{{ __("Liste d'attente") }}</button>
                                        @endif
                                        <input type="hidden" name="lignes[{{ $ligne['id'] }}]" value="0" data-input>
                                    </div>
                                @endforeach
                            @endforeach

                            <div class="mb-3 mt-4">
                                <label class="show-label" for="nom_acheteur">{{ __('Prénom et Nom') }} <span class="text-danger">*</span></label>
                                <input type="text" class="show-input" id="nom_acheteur" name="nom_acheteur" value="{{ old('nom_acheteur') }}" placeholder="{{ __('Ex : Kofi Mensah') }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="show-label" for="email_acheteur">Email <span class="text-danger">*</span></label>
                                <input type="email" class="show-input" id="email_acheteur" name="email_acheteur" value="{{ old('email_acheteur') }}" placeholder="{{ __('votre@email.com') }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="show-label" for="whatsapp_acheteur">{{ __('N° WhatsApp') }} <span class="text-danger">*</span></label>
                                <input type="tel" class="show-input" id="whatsapp_acheteur" name="whatsapp_acheteur" value="{{ old('whatsapp_acheteur') }}" placeholder="+229 XX XX XX XX" required>
                            </div>
                            <div class="mb-3" id="blocPromo">
                                <label class="show-label" for="code_promo">{{ __('Code promo') }} <span class="text-muted fw-normal">({{ __('optionnel') }})</span></label>
                                <input type="text" class="show-input" id="code_promo" name="code_promo" value="{{ old('code_promo') }}" placeholder="PROMO-XXXXXX" style="text-transform:uppercase;">
                            </div>
                            @if($partFrais > 0)
                                <div class="show-frais">
                                    <span>{{ __('Frais de service (:taux %)', ['taux' => rtrim(rtrim(number_format($partFrais, 2, ',', ''), '0'), ',')]) }}</span>
                                    <strong data-frais>0 FCFA</strong>
                                </div>
                            @endif
                            <div class="show-total" id="blocTotal">
                                <span class="fw-bold" data-nombre>{{ __("Aucun billet choisi") }}</span>
                                <span class="show-total-price" data-total>0 FCFA</span>
                            </div>
                            <button type="submit" class="show-btn show-btn-primary" id="btnPayer" {{ $lignesAchat->isEmpty() ? 'disabled' : '' }}>
                                <i class="bi bi-shield-lock me-2"></i> <span data-libelle>{{ __("Payer avec Mobile Money") }}</span>
                            </button>
                            <p class="show-secure"><i class="bi bi-shield-check me-1" style="color:var(--violet);"></i> {{ __('Paiement 100% sécurisé — Ticket PDF envoyé par email') }}</p>
                        </form>

                        {{-- Barre du panier, fixée en bas de l'écran sur téléphone --}}
                        <div class="achat-barre" id="barrePanier"
                             data-libelle-depart="{{ $evenement->gratuit ? $evenement->getTextes()['participer_gratuit'] : $evenement->getTextes()['acheter'] }}">
                            <div>
                                <div class="achat-barre-n" data-nombre>{{ __("Aucun billet choisi") }}</div>
                                <div class="achat-barre-t" data-total>0 FCFA</div>
                            </div>
                            <button type="button" class="show-btn show-btn-primary" id="btnContinuerBarre" style="width:auto;"><span data-barre-libelle>{{ __("Continuer") }}</span> <i class="bi bi-arrow-down ms-1" data-barre-icone></i></button>
                        </div>
                        @endif
                    </div>
                    @endif
                </div>
            </div>

            <!-- Colonne droite : Co-parrainage + Programme + Partager + Lieu + Question + Autres événements -->
            <div class="col-lg-4 show-event-sidebar">

                @if($evenement->co_parrainage_actif && !$evenement->gratuit)
                    {{-- Ordinateur uniquement : sur téléphone, le bloc est déjà affiché sous l'en-tête --}}
                    <div class="d-none d-lg-flex" style="align-items:center;justify-content:space-between;gap:0.5rem;margin-bottom:0.9rem;background:linear-gradient(90deg,rgba(254,213,20,0.12),rgba(84,38,128,0.08));border:1px solid rgba(254,213,20,0.5);border-radius:12px;padding:0.55rem 0.7rem;">
                        <div style="display:flex;align-items:center;gap:0.5rem;min-width:0;">
                            <div style="width:32px;height:32px;border-radius:9px;background:linear-gradient(135deg,#542680,#9972B0);color:#fff;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:0.9rem;"><i class="bi bi-share-fill"></i></div>
                            <div style="min-width:0;">
                                <div style="font-weight:700;font-size:0.8rem;color:#211C31;line-height:1.1;">{{ __("Co-parrainage activé") }}</div>
                                <div style="font-size:0.72rem;color:#6c757d;line-height:1.1;">{{ rtrim(rtrim(number_format($evenement->tauxNetAffilie(), 2, ',', ' '), '0'), ',') }} % / {{ __('billet') }}</div>
                            </div>
                        </div>
                        <a href="{{ auth('affiliate')->check() ? route('affiliate.liens') : route('affiliate.register') }}" style="display:inline-flex;align-items:center;gap:0.3rem;padding:0.38rem 0.6rem;border-radius:8px;background:linear-gradient(135deg,#542680,#9972B0);color:#fff;text-decoration:none;font-weight:700;font-size:0.72rem;white-space:nowrap;flex-shrink:0;">
                            <i class="bi bi-person-plus-fill"></i> {{ __("Devenir affilié") }}
                        </a>
                    </div>
                @endif

                @if($evenement->dates->count() > 1 && ! ($billetteriePasOuverte ?? false))
                    <!-- Programme -->
                    <div class="show-card show-card-left">
                        <h5 class="show-card-title">{{ __("Programme") }}</h5>
                        <ul class="list-unstyled mb-0">
                            @foreach($evenement->dates as $jour)
                                @php $tarifDuJour = $tarifs->firstWhere('evenement_date_id', $jour->id); @endphp
                                <li class="d-flex justify-content-between align-items-center gap-2 py-2 {{ $loop->last ? '' : 'border-bottom' }}" style="font-size:0.9rem;">
                                    <span><strong style="color:var(--violet);">{{ $jour->libelle() }}</strong> {{ $jour->date_debut->isoFormat('ddd D MMM · HH:mm') }}</span>
                                    @if($tarifDuJour && (float) $tarifDuJour->prix <= 0)
                                        <span class="badge" style="background:#b2e0d6;color:#1d4a3f;">{{ __("Gratuit") }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Partager -->
                <div class="show-card show-card-left">
                    <h5 class="show-card-title">{{ __("Partager") }}</h5>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="show-share-btn" onclick="copyLink()" title="{{ __('Copier le lien') }}">
                            <i class="bi bi-link-45deg"></i>
                        </button>
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" class="show-share-btn" title="{{ __('Partager sur :reseau', ['reseau' => 'Facebook']) }}">
                            <i class="bi bi-facebook"></i>
                        </a>
                        <a href="https://wa.me/?text={{ urlencode($evenement->titre . ' - ' . url()->current()) }}" target="_blank" class="show-share-btn" title="{{ __('Partager sur :reseau', ['reseau' => 'WhatsApp']) }}">
                            <i class="bi bi-whatsapp"></i>
                        </a>
                        {{-- Instagram n'a pas de lien de partage web :
                             on copie le lien de l'événement puis on ouvre l'application --}}
                        <button type="button" class="show-share-btn" onclick="partagerVia('https://www.instagram.com/', 'Instagram', @js(__('votre story ou votre bio')))" title="{{ __('Partager sur :reseau', ['reseau' => 'Instagram']) }}">
                            <i class="bi bi-instagram"></i>
                        </button>
                    </div>
                    @php $lienEvenement = route('evenements.public.show', $evenement); @endphp
                    <div class="show-qr">
                        {{-- Correction d'erreur « H » : le logo au centre ne gêne pas la lecture, comme sur les billets --}}
                        <div class="show-qr-cadre">
                            <img id="qrEvenement" src="{{ \App\Services\QrCodeService::generateDataUri($lienEvenement, 300, 'H') }}" alt="{{ __("QR code vers la page de l'événement :titre", ['titre' => $evenement->titre]) }}" width="96" height="96">
                            <img id="qrLogo" class="show-qr-logo" src="{{ asset('images/paxevent_icone1.png') }}" alt="">
                        </div>
                        <div>
                            <p>{{ __("Partager votre QR code") }}</p>
                            <button type="button" class="show-btn" id="btnTelechargerQr" style="width:auto;padding:.4rem .8rem;font-size:.8rem;" data-nom="qr-{{ $evenement->slug ?? $evenement->id }}.png">
                                <i class="bi bi-download me-1"></i> {{ __("Télécharger") }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Lieu -->
                <div class="show-card show-card-left">
                    <h5 class="show-card-title">{{ __("Lieu") }}</h5>
                    <div class="show-map">
                        <a class="show-map-ouvrir" href="https://www.google.com/maps/dir/?api=1&destination={{ urlencode($evenement->lieu) }}" target="_blank" rel="noopener" aria-label="Ouvrir l'itinéraire vers {{ $evenement->lieu }} dans Google Maps">
                            <span><i class="bi bi-cursor-fill me-1"></i> {{ __("Suivre l'itinéraire") }}</span>
                        </a>
                        <iframe id="carteLieu" src="https://www.google.com/maps?q={{ urlencode($evenement->lieu) }}&output=embed" width="100%" height="220" style="border:0;" allowfullscreen="" loading="lazy" title="Carte : {{ $evenement->lieu }}"></iframe>
                    </div>
                    <p class="show-card-text mt-2 mb-2" style="font-size:0.85rem;" id="lieuTexte">{{ $evenement->lieu }}</p>
                    <button type="button" class="show-btn show-btn-primary" id="btnItineraire" data-lieu="{{ $evenement->lieu }}">
                        <i class="bi bi-sign-turn-right me-2"></i> {{ __("Itinéraire") }}
                    </button>
                    <div id="itineraireActions" class="gap-2" style="display:none;">
                        <a id="lienNavigation" class="show-btn show-btn-primary" href="https://www.google.com/maps/dir/?api=1&destination={{ urlencode($evenement->lieu) }}" target="_blank" rel="noopener">
                            <i class="bi bi-cursor me-2"></i> {{ __("Lancer la navigation") }}
                        </a>
                        <button type="button" class="show-btn" id="btnMasquerItineraire" style="width:auto;">{{ __("Masquer") }}</button>
                    </div>
                </div>

                <!-- Organisateur -->
                <div class="show-card show-card-left">
                    <h5 class="show-card-title">{{ __('Une question ?') }}</h5>
                    <div class="show-org">
                        <div class="show-org-avatar" aria-hidden="true">{{ $orgInitiales }}</div>
                        <div class="show-org-info">
                            <div class="show-org-nom">
                                <span>{{ $orgNom }}</span>
                                @if($organisateurVerifie)
                                    <span class="show-org-verifie" title="{{ __('Profil et pièces justificatives validés par PaxEvent') }}">
                                        <i class="bi bi-patch-check-fill" aria-hidden="true"></i>
                                    </span>
                                @endif
                            </div>
                            <div class="show-org-role">{{ $orgRole }}</div>
                        </div>
                    </div>
                    <button type="button" class="show-btn show-btn-primary" data-bs-toggle="modal" data-bs-target="#contactOrganisateurModal">
                        <i class="bi bi-envelope me-2" aria-hidden="true"></i> {{ __("Contacter l'organisateur") }}
                    </button>
                </div>

                <!-- Autres événements -->
                @if($autresEvenements->isNotEmpty())
                    <div class="show-card show-card-left show-autres">
                        <h5 class="show-card-title">{{ __("Autres événements") }}</h5>
                        <div class="show-autres-grille">
                            @foreach($autresEvenements as $autre)
                                <a href="{{ route('evenements.public.show', $autre) }}" class="show-other-card">
                                    @if($autre->image)
                                        <img src="{{ asset('storage/' . $autre->image) }}" alt="">
                                    @else
                                        <div class="show-other-placeholder"><i class="bi bi-calendar-event"></i></div>
                                    @endif
                                    <div class="flex-grow-1" style="min-width:0;">
                                        <div class="show-other-title">{{ $autre->titre }}</div>
                                        <div class="show-other-date"><i class="bi bi-calendar3 me-1"></i>{{ $autre->date_event->isoFormat('D MMM YYYY') }}</div>
                                    </div>
                                    <i class="bi bi-chevron-right" style="color:#aaa; font-size:0.8rem;"></i>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
            </div>
        </div>
    </div>

    {{-- Liste d'attente d'un tarif complet --}}
    <div class="modal fade" id="modalListeAttente" tabindex="-1" aria-labelledby="titreListeAttente" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="formListeAttente" style="border-radius:16px;" novalidate>
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h5 class="modal-title fw-bold" id="titreListeAttente">{{ __("Liste d'attente") }}</h5>
                        <small class="text-muted" data-attente-tarif></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Fermer') }}"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">{{ __("Ce billet est complet. Laissez votre email : vous serez prévenu(e) dès que des places seront ajoutées.") }}</p>
                    <input type="hidden" name="tarif_id">
                    <div class="mb-3">
                        <label class="show-label" for="attente_email">Email <span class="text-danger">*</span></label>
                        <input type="email" class="show-input" id="attente_email" name="email" placeholder="{{ __('votre@email.com') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="show-label" for="attente_quantite">{{ __('Nombre de places souhaitées') }} <span class="text-danger">*</span></label>
                        <input type="number" class="show-input" id="attente_quantite" name="quantite" value="1" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="show-label" for="attente_nom">{{ __('Prénom et Nom') }} <span class="text-muted fw-normal">({{ __('facultatif') }})</span></label>
                        <input type="text" class="show-input" id="attente_nom" name="nom" placeholder="{{ __('Ex : Kofi Mensah') }}">
                    </div>
                    <div class="mb-1">
                        <label class="show-label" for="attente_whatsapp">{{ __('N° WhatsApp') }} <span class="text-muted fw-normal">({{ __('facultatif') }})</span></label>
                        <input type="tel" class="show-input" id="attente_whatsapp" name="whatsapp" placeholder="+229 XX XX XX XX">
                    </div>
                    <div class="text-danger small mt-2 d-none" data-attente-erreur role="alert"></div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="submit" class="show-btn show-btn-primary" data-attente-envoyer>{{ __("Envoyer") }}</button>
                </div>
            </form>
        </div>
    </div>

<style>
.achat-section{font-size:.78rem;font-weight:700;color:var(--violet);text-transform:uppercase;letter-spacing:.03em;margin:1.1rem 0 .5rem}
.achat-ligne{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:1rem;align-items:center;border:1.5px solid #e6e3eb;border-radius:14px;padding:.8rem 1rem;margin-bottom:.5rem;background:#fff;transition:border-color .15s}
.achat-ligne.is-on{border-color:#542680;background:#faf7fc}
.achat-pack{background:#faf7fc;border-color:#cdbbe0}
.achat-vip{background:#211C31;border-color:#211C31;color:#fff}
.achat-vip .achat-sous,.achat-vip .achat-bas,.achat-vip .achat-complet{color:#e4dfea}
.achat-vip .achat-montant{color:#FED514}
.achat-vip.is-on{border-color:#FED514;background:#211C31}
.achat-nom{font-weight:600;font-size:.78em}
.achat-l1,.achat-l2{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.achat-l1{font-size:1.3rem}
.achat-l2{font-size:.86rem;color:#6b6474;margin-top:.2rem}
.achat-sep{color:#b7b0c0;margin:0 .15rem}
.achat-l1 .achat-montant{display:inline}
.achat-step{display:inline-flex;align-items:center;gap:.6rem}
@media (max-width:575.98px){.achat-ligne{gap:.5rem;padding:.7rem .75rem}.achat-step{gap:.35rem}.achat-step button{width:32px!important;height:32px!important}.achat-l1{font-size:1.15rem}.achat-l2{font-size:.78rem}.achat-sep{margin:0 .05rem}.achat-eco{font-size:.66rem;padding:.1rem .4rem;margin-left:.2rem}}
.achat-step button{width:36px;height:36px;border-radius:50%;border:0;background:#542680;color:#fff;font-size:1.15rem;line-height:1;display:flex;align-items:center;justify-content:center;padding:0}
.achat-step button[data-moins]{background:#fff;border:1.5px solid #d9d4df;color:#6b6474}
.achat-step button:disabled{background:#fff;border:1.5px solid #e6e3eb;color:#c9c3d1}
.achat-step span{min-width:18px;text-align:center;font-weight:700;color:#6b6474}
.achat-vip .achat-step span,.achat-vip .achat-l2{color:#e4dfea}
.achat-vip .achat-step button[data-moins]{background:transparent;border-color:#6b6474;color:#e4dfea}
.achat-sous{font-size:.8rem;color:#6b6474}
.achat-eco{display:inline-block;margin-left:.35rem;background:#FED514;color:#211C31;font-size:.72rem;font-weight:700;padding:.15rem .55rem;border-radius:99px}
.achat-prix{text-align:right}
.achat-montant{font-weight:700;color:#542680;white-space:nowrap}
.achat-bas{font-weight:600}
.achat-complet{font-weight:600;color:#a5322a}
.achat-attente{border:0;background:none;color:#542680;font-weight:600;text-decoration:underline;font-size:.85rem;padding:.6rem 0}
.achat-vip .achat-attente{color:#FED514}
.achat-attente{border:1.5px solid #542680;border-radius:99px;text-decoration:none;padding:.4rem .9rem;white-space:nowrap}
.achat-attente.is-inscrit{border-color:#428c79;background:#e5f4e4;color:#245a4c}
.achat-vip .achat-attente{border-color:#FED514}
.achat-complet-ligne{opacity:.85}
.achat-barre{display:none}
@media (max-width:991.98px){
  .achat-barre.is-visible{display:flex;position:fixed;left:0;right:0;bottom:0;z-index:1030;background:#fff;border-top:1px solid #e6e3eb;padding:.75rem 1rem;align-items:center;justify-content:space-between;gap:1rem;box-shadow:0 -6px 18px rgba(33,28,49,.08)}
  body.achat-barre-ouverte{padding-bottom:84px}
}
.achat-barre-n{font-size:.75rem;color:#6b6474}
.achat-barre-t{font-size:1.1rem;font-weight:800;color:#211C31}
@media (max-width:991.98px){
  .achat-barre.is-visible.en-ligne{position:static;box-shadow:none;border-top:0;border-bottom:1px solid #e6e3eb}
  body.achat-barre-en-ligne{padding-bottom:0}
}
.achat-barre.est-vide #btnContinuerBarre{flex:1;max-width:60%;justify-content:center;padding:.75rem 1rem;font-size:1rem}
</style>
</div>

<!-- Modal Contacter -->
<div class="modal fade" id="contactOrganisateurModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius:14px; border:none;">
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold" style="color:#211C31;"><i class="bi bi-envelope me-2" style="color:var(--violet);"></i> {{ __("Contacter l'organisateur") }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p style="color:#6c757d; font-size:0.85rem; margin-bottom:1rem;">
                    {{ __('Votre message sera envoyé à') }} <strong>{{ $orgNom }}</strong> ({{ __('organisateur de') }} <strong>{{ $evenement->titre }}</strong>).
                </p>
                <form action="{{ route('evenements.contacter-organisateur', $evenement) }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="show-label">{{ __('Votre nom') }} <span class="text-danger">*</span></label>
                        <input type="text" name="nom" class="show-input" placeholder="{{ __('Ex : Kofi Mensah') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="show-label">{{ __('Votre email') }} <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="show-input" placeholder="{{ __('votre@email.com') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="show-label">{{ __('Message') }} <span class="text-danger">*</span></label>
                        <textarea name="message" class="show-input" rows="4" placeholder="{{ __('Écrivez votre message ici...') }}" required minlength="10"></textarea>
                    </div>
                    <button type="submit" class="show-btn show-btn-primary" style="background:var(--violet);">
                        <i class="bi bi-send me-2"></i> {{ __("Envoyer le message") }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
/* ===== LAYOUT ===== */
.show-event {
    background: #f7f5f3;
    padding-bottom: 3rem;
}

/* ===== EN-TÊTE (style du récapitulatif d'achat) ===== */
.show-event { padding-top: 2rem; }
.show-entete {
    background: #fff;
    border-radius: 18px;
    overflow: hidden;
    overflow: clip; /* « hidden » empêcherait la colonne droite de rester collée au défilement */
    box-shadow: 0 6px 24px rgba(33,28,49,.08);
}
.show-entete-image {
    position: relative;
    min-height: 440px;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 1.5rem;
    color: #fff;
    overflow: hidden;
    border-radius: 18px 18px 0 0;
    isolation: isolate;
}
.show-entete-fond {
    position: absolute;
    inset: 0;
    z-index: -1;
    background: linear-gradient(135deg, #542680, #9972B0) center 30% / cover;
}
/* Coin haut droit : affiche encadrée (ordinateur) puis vignette de date */
.show-coin {
    position: absolute;
    top: 1.5rem;
    right: 1.5rem;
    display: flex;
    align-items: flex-start;
    gap: 1rem;
}
.show-affiche {
    display: none;
    /* Taille fixe quelle que soit l'image importée : ce qui dépasse est rogné */
    width: min(460px, 44%);
    height: 280px;
    object-fit: cover;
    border: 6px solid #fff;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,.45);
}
@media (min-width: 992px) {
    .show-coin { bottom: 1.5rem; }
    .show-affiche { display: block; align-self: center; width: min(460px, 44vw); }
    /* Ordinateur : texte à gauche, affiche + date à droite, côte à côte (jamais l'un sur l'autre) */
    .show-entete-image { flex-direction: row; align-items: stretch; gap: 2rem; }
    .show-entete-texte { flex: 1 1 auto; min-width: 0; display: flex; flex-direction: column; justify-content: flex-end; }
    .show-entete-image .show-coin { position: static; order: 2; flex: 0 0 auto; align-self: stretch; }
    .show-coin .show-date { align-self: flex-start; }
    .show-entete-image .show-affiche { flex: 0 0 300px; width: 300px; max-width: 300px; }
    /* Titre : 2 lignes au plus, coupé proprement */
    .show-title { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; overflow-wrap: break-word; }
    /* Infos du bas : toujours sur une seule ligne, le lieu se raccourcit si besoin */
    .show-entete-image .show-meta { flex-wrap: nowrap; min-width: 0; }
    .show-entete-image .show-meta > span { white-space: nowrap; flex-shrink: 0; }
    .show-entete-image .show-meta > span:has(.bi-geo-alt) { flex-shrink: 1; min-width: 7rem; overflow: hidden; text-overflow: ellipsis; }
    /* L'affiche étant montrée en entier, le fond devient un simple décor */
    .show-entete-image:has(.show-affiche) .show-entete-fond { inset: -24px; filter: blur(10px); }
}
.show-affiche-mobile { background: #211C31; padding: 0 .5rem .5rem; }
.show-affiche-mobile img { border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,.35); }
.show-verified-coin { margin: 0; align-self: flex-start; margin-right: auto; }
.show-affiche-mobile img { display: block; width: 100%; height: auto; max-height: 75vh; object-fit: contain; }
.show-date {
    min-width: 64px;
    padding: .55rem .8rem;
    border-radius: 14px;
    background: #fff;
    color: #211C31;
    text-align: center;
    line-height: 1.1;
}
.show-date-jour { display: block; font-size: 1.6rem; font-weight: 800; white-space: nowrap; }
.show-date-mois { display: block; font-size: .72rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #542680; }
.show-date-detail { display: block; margin-top: .3rem; padding-top: .3rem; border-top: 1px solid #ece8f0; font-size: .8rem; font-weight: 700; white-space: nowrap; }
.show-kicker {
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: .12em;
    text-transform: uppercase;
    opacity: .9;
}
.show-entete-corps { padding: 1.5rem; }
.show-org-verifie { display:inline-flex; color:#2e7d4f; font-size:1rem; cursor:help; }
/* En haut à gauche de l'image ; la marge basse pousse le titre et les infos en bas */
.show-verified-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.25rem 0.7rem;
    border-radius: 999px;
    align-self: flex-start;
    margin-bottom: auto;
    white-space: nowrap;
    background: rgba(35, 99, 64, 0.85);
    color: #fff;
    font-size: 0.72rem;
    font-weight: 700;
    cursor: help;
}
.show-org { display:flex; align-items:center; gap:.75rem; margin-bottom:1rem; }
.show-org-avatar {
    width:44px; height:44px; border-radius:50%; flex-shrink:0;
    display:grid; place-items:center; background:rgba(84,38,128,.1); color:#542680;
    font-weight:800; font-size:.9rem;
}
.show-org-info { min-width:0; }
.show-org-nom { display:flex; align-items:center; gap:.35rem; font-weight:800; color:#211C31; font-size:.95rem; }
.show-org-role { font-size:.78rem; color:#6c757d; }
.show-title {
    font-size: 2.2rem;
    font-weight: 800;
    color: #fff;
    margin: .2rem 0 0;
    overflow-wrap: anywhere;
    line-height: 1.2;
    letter-spacing: -0.02em;
}
.show-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem 1.2rem;
    margin-top: .6rem;
    color: rgba(255,255,255,.92);
    font-size: 0.92rem;
}
.show-meta i { margin-right: 0.35rem; }
.show-status-badge {
    display: inline-flex;
    padding: 0.35rem 1rem;
    border-radius: 8px;
    font-size: 0.78rem;
    font-weight: 600;
    letter-spacing: 0.2px;
}
.show-status-badge.available {
    background: rgba(18,151,110,0.1);
    color: #3ab87a;
    border: 1px solid rgba(18,151,110,0.15);
}
.show-status-badge.closed {
    background: rgba(231,76,60,0.08);
    color: #e74c3c;
    border: 1px solid rgba(231,76,60,0.12);
}

/* ===== INFOS ===== */
.show-infos {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-bottom: 1.5rem;
}
.show-info-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.55rem 1rem;
    border-radius: 10px;
    background: #fff;
    border: 1px solid #ede5f0;
    font-size: 0.82rem;
}
.show-info-chip i { color: var(--violet); font-size: 0.9rem; }

/* ===== CARDS ===== */
.show-card {
    margin-bottom: 2.25rem;
}
.show-card:last-child { margin-bottom: 0; }
.show-card-title {
    font-size: 1.15rem;
    font-weight: 800;
    color: #211C31;
    margin: 0 0 0.85rem;
}
.show-card-text {
    font-size: 0.88rem;
    color: #6c757d;
    line-height: 1.8;
    margin: 0;
}

/* Description : 5 lignes sur ordinateur, 3 sur mobile, puis « Lire plus » */
.show-desc { white-space: pre-line; }
.show-desc-toggle {
    background: none; border: 0; padding: 0.35rem 0 0;
    color: var(--violet); font-weight: 600; font-size: 0.88rem;
}
.show-desc.is-court {
    display: -webkit-box; -webkit-line-clamp: 5; line-clamp: 5;
    -webkit-box-orient: vertical; overflow: hidden;
}
@media (max-width: 767.98px) {
    .show-desc.is-court { -webkit-line-clamp: 3; line-clamp: 3; }
}

/* ===== MAP ===== */
.show-map {
    position: relative;
    border-radius: 10px;
    overflow: hidden;
    border: 1px solid #ede5f0;
}
/* Toute la carte est cliquable : ouvre la navigation Google Maps, qui suit la position */
.show-map-ouvrir {
    position: absolute;
    inset: 0;
    z-index: 2;
    display: flex;
    align-items: flex-end;
    justify-content: flex-end;
    padding: .6rem;
    text-decoration: none;
}
.show-map-ouvrir span {
    background: #542680;
    color: #fff;
    font-size: .78rem;
    font-weight: 700;
    padding: .4rem .7rem;
    border-radius: 999px;
    box-shadow: 0 4px 12px rgba(33,28,49,.25);
}
.show-qr {
    display: flex;
    align-items: center;
    gap: .9rem;
    margin-top: 1rem;
}
.show-qr-cadre { position: relative; flex-shrink: 0; }
.alerte-ouverture { margin-top: 1rem; }
.alerte-form { display: flex; gap: .5rem; }
.alerte-form .show-input { flex: 1; min-width: 0; }
.alerte-form .show-btn { width: auto; white-space: nowrap; }
.alerte-retour { margin: .6rem 0 0; font-size: .85rem; text-align: center; color: #1e7a46; }
.alerte-retour.erreur { color: #c0392b; }
.show-qr-logo {
    position: absolute;
    top: 50%; left: 50%;
    width: 24px !important; height: 24px !important;
    transform: translate(-50%, -50%);
    padding: 3px !important;
    border-radius: 50% !important;
    border: 0 !important;
    background: #fff;
    object-fit: contain;
}
.show-qr #qrEvenement {
    display: block;
    width: 96px;
    height: 96px;
    padding: 6px;
    background: #fff;
    border: 1px solid #ede5f0;
    border-radius: 10px;
}
.show-qr p { font-size: .8rem; color: #6b6474; margin: 0 0 .5rem; }

/* ===== SHARE ===== */
.show-share-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 10px;
    border: 1px solid #ede5f0;
    background: #fff;
    color: #6c757d;
    text-decoration: none;
    font-size: 1rem;
    transition: all 0.2s;
    cursor: pointer;
}
.show-share-btn:hover {
    border-color: var(--violet);
    background: rgba(135,66,139,0.04);
    color: var(--violet);
}

/* ===== SIDEBAR ===== */
.show-sidebar { position: sticky; top: 90px; }
.show-bilan { font-size: 1.25rem; font-weight: 800; color: #542680; margin: .25rem 0 1.25rem; }
.show-btn-suite { display: inline-flex; align-items: center; background: #542680; color: #fff; font-weight: 700; padding: .75rem 1.5rem; border-radius: 999px; text-decoration: none; box-shadow: 0 8px 20px rgba(84,38,128,.25); transition: transform .15s, background .15s; }
.show-btn-suite:hover { background: #431e66; color: #fff; transform: translateY(-2px); }
.show-lock-icon {
    width: 56px;
    height: 56px;
    border-radius: 50%;
    background: rgba(231,76,60,0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 12px;
    color: var(--danger);
    font-size: 1.4rem;
}
.show-ticket-header {
    margin-bottom: 1.25rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}
.show-ticket-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: rgba(84,38,128,0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    color: #542680;
    font-size: 1.3rem;
}

/* ===== TARIFS ===== */
.show-tarif {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.85rem 1rem;
    border: 2px solid #ede5f0;
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.2s;
    background: #fff;
}
.show-tarif:hover { border-color: #9972B0; }
.show-tarif.selected { border-color: #542680; background: rgba(84,38,128,0.04); }
.show-tarif input[type="radio"] { display: none; }
.show-tarif-badge {
    font-size: 0.7rem;
    font-weight: 700;
    padding: 0.2rem 0.6rem;
    border-radius: 6px;
}
.show-tarif-price {
    margin-left: auto;
    color: #542680;
    font-size: 1rem;
}

/* ===== FORM ===== */
.show-label {
    font-size: 0.82rem;
    font-weight: 600;
    color: #211C31;
    margin-bottom: 0.3rem;
    display: block;
}
.show-input {
    width: 100%;
    padding: 0.65rem 1rem;
    border: 1.5px solid #ede5f0;
    border-radius: 10px;
    font-size: 0.85rem;
    outline: none;
    transition: all 0.2s;
    background: #fafafa;
}
.show-input:focus {
    border-color: #542680;
    box-shadow: 0 0 0 3px rgba(84,38,128,0.08);
    background: #fff;
}
.show-qty {
    display: inline-flex;
    align-items: center;
    border: 1.5px solid #ede5f0;
    border-radius: 10px;
    overflow: hidden;
}
.show-qty button {
    width: 38px; height: 38px; border: none;
    background: #f7f5f3; color: #333;
    font-size: 1.1rem; cursor: pointer; transition: background 0.15s;
}
.show-qty button:hover { background: #e8e4e0; }
.show-qty input {
    width: 52px; height: 38px; border: none;
    text-align: center; font-weight: 700; font-size: 0.95rem;
    outline: none;
}
.show-frais { display: flex; justify-content: space-between; gap: 1rem; margin-bottom: .8rem; font-size: .95rem; color: #211C31; }
.show-total {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    border-top: 2px dashed #ddd6e3;
    padding-top: 1rem;
    margin-bottom: 1rem;
    color: #211C31;
}
.show-total-price {
    font-size: 1.9rem;
    font-weight: 800;
    color: #211C31;
}
.show-btn {
    display: block;
    width: 100%;
    padding: 0.85rem;
    border: none;
    border-radius: 12px;
    font-weight: 700;
    font-size: 0.9rem;
    text-align: center;
    cursor: pointer;
    transition: all 0.25s;
}
.show-btn-primary {
    text-decoration: none;
    background: #542680;
    color: #fff;
}
.show-btn-primary:hover:not(:disabled) {
    background: #45206a;
    color: #fff;
}
.show-btn-primary:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
.show-secure {
    text-align: center;
    font-size: 0.72rem;
    color: #6c757d;
    margin: 0.5rem 0 0;
}

/* ===== AUTRES ÉVÉNEMENTS ===== */
.show-autres-grille { display: grid; gap: 0.75rem; }
.show-other-card {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem 0.9rem;
    border-radius: 14px;
    background: #fff;
    border: 1px solid #ece8f0;
    text-decoration: none;
    transition: background 0.2s;
}
.show-other-card:hover { background: #faf7fc; border-color: #cdbbe0; }
.show-other-card img {
    width: 50px;
    height: 50px;
    object-fit: cover;
    border-radius: 8px;
    flex-shrink: 0;
}
.show-other-placeholder {
    width: 50px;
    height: 50px;
    background: #e8e8e8;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    color: #999;
}
.show-other-title {
    font-weight: 700;
    font-size: 0.82rem;
    color: #211C31;
    line-height: 1.3;
    overflow-wrap: anywhere;
    display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2;
    -webkit-box-orient: vertical; overflow: hidden;
}
.show-other-date {
    font-size: 0.72rem;
    color: #9a9a9a;
}

@media (min-width: 992px) {
    .show-event-sidebar {
        position: sticky;
        top: 90px;
        align-self: start;
        padding-left: 1.5rem;
    }
    /* Filet entre les deux colonnes, sur toute la hauteur */
    .show-event-content { padding-right: 1.5rem; border-right: 1px solid #ece8f0; }
}
@media (max-width: 991px) {
    .show-event-sidebar { position: static; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #ece8f0; }
}
.share-native {
    background: linear-gradient(135deg, #542680, #7b3fa0) !important;
    color: #fff !important;
    border: none !important;
}
.share-native:hover {
    opacity: 0.9;
    transform: scale(1.1);
}

/* ===== BANDEAU CO-PARRAINAGE ===== */
.co-parrain-banner {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
    background: linear-gradient(135deg, rgba(254,213,20,0.14), rgba(84,38,128,0.06));
    border: 1px solid rgba(254,213,20,0.55) !important;
}
.co-parrain-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    border-radius: 12px;
    flex-shrink: 0;
    background: linear-gradient(135deg, #542680, #9972B0);
    color: #fff;
    font-size: 1.2rem;
}
.co-parrain-body { flex: 1; min-width: 200px; }
.co-parrain-title {
    font-size: 0.95rem;
    font-weight: 700;
    color: #211C31;
    margin: 0 0 0.2rem;
}
.co-parrain-text {
    font-size: 0.85rem;
    color: #6c757d;
    margin: 0;
    line-height: 1.6;
}
.co-parrain-text strong { color: #542680; }
.co-parrain-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.65rem 1.25rem;
    border-radius: 10px;
    flex-shrink: 0;
    background: linear-gradient(135deg, #542680, #9972B0);
    color: #fff;
    font-weight: 700;
    font-size: 0.85rem;
    text-decoration: none;
    white-space: nowrap;
    transition: all 0.25s;
}
.co-parrain-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(84,38,128,0.35);
    color: #fff;
}
@media (max-width: 575px) {
    .co-parrain-banner { flex-direction: column; align-items: flex-start; }
    .co-parrain-btn { width: 100%; justify-content: center; }
}
@media (max-width: 991.98px) {
    body.achat-a-l-ecran .pax-whatsapp { opacity: 0; visibility: hidden; pointer-events: none; }
    /* Au-dessus de la barre d'achat quand elle est fixée en bas */
    body.achat-barre-ouverte:not(.achat-barre-en-ligne) .pax-whatsapp { bottom: 98px; }
}
@media (max-width: 767px) {
    /* Badge vérifié collé à gauche, date à droite, sur la même ligne */
    .show-coin { top: 1.25rem; right: 1.25rem; left: 1.25rem; justify-content: space-between; }
    .show-date { min-width: 56px; padding: .45rem .65rem; }
    .show-date-jour { font-size: 1.3rem; }
    .show-event { padding-top: 1rem; }
    .show-entete-image { min-height: 0; padding: 4.75rem 1.25rem 1.25rem; }
    /* Mobile : fond uni violet sombre, l'affiche est montrée entière juste en dessous */
    .show-entete-fond { background: radial-gradient(120% 90% at 100% 0%, #542680 0%, #2b2140 55%, #211C31 100%) !important; }
    .show-entete-corps { padding: 1.25rem; }
    .show-title { font-size: 1.6rem; }
    .show-infos { gap: 0.5rem; }
}
</style>

<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 9999;">
    <div id="shareToast" class="toast align-items-center text-bg-success border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
// Téléphone : le bouton WhatsApp s'efface tant que le formulaire d'achat est à l'écran.
document.addEventListener('DOMContentLoaded', function () {
    const formulaire = document.querySelector('#reserver form');
    if (!formulaire || !('IntersectionObserver' in window)) return;
    new IntersectionObserver(function (entrees) {
        document.body.classList.toggle('achat-a-l-ecran', entrees[entrees.length - 1].isIntersecting);
    }).observe(formulaire);
});
// Description longue : 5 lignes (3 sur mobile), bouton « Lire plus / Réduire ».
(function () {
    const desc = document.getElementById('show-desc');
    const btn = document.getElementById('show-desc-toggle');
    if (!desc || !btn) return;
    const libelles = { plus: @json(__('Lire plus')), moins: @json(__('Réduire')) };
    let ouvert = false;
    function maj() {
        desc.classList.toggle('is-court', !ouvert);
        const tronque = desc.scrollHeight > desc.clientHeight + 1;
        btn.classList.toggle('d-none', !ouvert && !tronque);
        btn.setAttribute('aria-expanded', String(ouvert));
        btn.querySelector('span').textContent = ouvert ? libelles.moins : libelles.plus;
    }
    btn.addEventListener('click', () => { ouvert = !ouvert; maj(); });
    window.addEventListener('resize', maj);
    maj();
})();
function copyLink() {
    navigator.clipboard.writeText(window.location.href).then(() => {
        showToast(@json(__('Lien copié dans le presse-papier !')), 'success');
    }).catch(() => {
        showToast(@json(__('Impossible de copier le lien')), 'danger');
    });
}

// Copie le lien de l'événement puis ouvre le réseau : le visiteur n'a plus qu'à coller.
function partagerVia(url, reseau, ou) {
    const ouvrir = () => window.open(url, '_blank', 'noopener');
    navigator.clipboard.writeText(window.location.href).then(() => {
        showToast(@json(__('Lien copié ! Collez-le dans :ou sur :reseau.')).replace(':ou', ou).replace(':reseau', reseau), 'success');
        setTimeout(ouvrir, 900);
    }).catch(() => {
        showToast(@json(__('Copiez le lien de la page, puis collez-le sur :reseau.')).replace(':reseau', reseau), 'danger');
        ouvrir();
    });
}

function shareEvent() {
    var data = {
        title: @json($evenement->titre),
        text: @json($evenement->titre . ' - ' . ($evenement->date_event ? $evenement->date_event->isoFormat('D MMM YYYY') : '') . ($evenement->lieu ? ' à ' . $evenement->lieu : '') . ($evenement->description ? ' - ' . strip_tags(Str::limit($evenement->description, 120)) : '')),
        url: window.location.href
    };
    if (navigator.share) {
        navigator.share(data).catch(function (error) {
            if (error && error.name === 'AbortError') return;
            copyLink();
        });
        return;
    }
    copyLink();
}

function showToast(message, type) {
    const el = document.getElementById('shareToast');
    el.querySelector('.toast-body').textContent = message;
    el.className = 'toast align-items-center text-bg-' + type + ' border-0';
    const toast = bootstrap.Toast.getOrCreateInstance(el, { autohide: true, delay: 3000 });
    toast.show();
}

// « Me prévenir à l'ouverture » : email seul, envoi sans recharger la page.
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('btnMePrevenir');
    const form = document.getElementById('formMePrevenir');
    const retour = document.getElementById('retourMePrevenir');
    if (!btn || !form) return;
    btn.addEventListener('click', function () {
        btn.hidden = true;
        form.hidden = false;
        form.querySelector('input[type=email]').focus();
    });
    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!form.checkValidity()) { form.reportValidity(); return; }
        const valider = form.querySelector('button[type=submit]');
        valider.disabled = true;
        retour.hidden = true;
        try {
            const r = await fetch(form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            });
            const d = await r.json().catch(() => ({}));
            if (r.ok) {
                form.hidden = true;
                retour.classList.remove('erreur');
                retour.textContent = d.message || @json(__("C'est noté !"));
            } else {
                retour.classList.add('erreur');
                retour.textContent = (d.errors && d.errors.email && d.errors.email[0]) || d.message || @json(__('Une erreur est survenue. Réessayez.'));
            }
        } catch (err) {
            retour.classList.add('erreur');
            retour.textContent = @json(__('Connexion impossible. Réessayez.'));
        }
        retour.hidden = false;
        valider.disabled = false;
    });
});

// QR code de partage : conversion en PNG pour pouvoir le publier partout.
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('btnTelechargerQr');
    const img = document.getElementById('qrEvenement');
    if (!btn || !img) return;
    btn.addEventListener('click', function () {
        const taille = 1024, marge = 64;
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = taille;
        const ctx = canvas.getContext('2d');
        const source = new Image();
        source.onload = function () {
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, taille, taille);
            ctx.imageSmoothingEnabled = false;
            ctx.drawImage(source, marge, marge, taille - 2 * marge, taille - 2 * marge);
            // Logo au centre dans un rond blanc, comme sur les billets
            const logo = document.getElementById('qrLogo');
            if (logo && logo.complete && logo.naturalWidth) {
                const r = taille * 0.11, c = taille / 2;
                ctx.beginPath(); ctx.arc(c, c, r, 0, Math.PI * 2); ctx.fillStyle = '#fff'; ctx.fill();
                const cote = r * 1.5, ratio = logo.naturalWidth / logo.naturalHeight;
                const w = ratio >= 1 ? cote : cote * ratio, h = ratio >= 1 ? cote / ratio : cote;
                ctx.imageSmoothingEnabled = true;
                ctx.drawImage(logo, c - w / 2, c - h / 2, w, h);
            }
            const a = document.createElement('a');
            a.download = btn.dataset.nom;
            a.href = canvas.toDataURL('image/png');
            a.click();
        };
        source.src = img.src;
    });
});

// Itinéraire : trajet affiché dans la carte depuis la position du visiteur
// (demandée seulement au clic), puis lien de navigation Google Maps.
document.addEventListener('DOMContentLoaded', function () {
    const bouton = document.getElementById('btnItineraire');
    if (!bouton) return;
    const carte = document.getElementById('carteLieu');
    const actions = document.getElementById('itineraireActions');
    const lien = document.getElementById('lienNavigation');
    const lieu = bouton.dataset.lieu;
    const srcInitial = carte.src;
    const libelleInitial = bouton.innerHTML;
    const urlNavigation = (origine) => 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(lieu)
        + (origine ? '&origin=' + encodeURIComponent(origine) : '');
    const afficherActions = () => { bouton.style.display = 'none'; actions.style.display = 'flex'; };

    bouton.addEventListener('click', function () {
        if (!navigator.geolocation) { lien.href = urlNavigation(); afficherActions(); return; }
        bouton.disabled = true;
        bouton.textContent = 'Localisation…';
        navigator.geolocation.getCurrentPosition(function (position) {
            const origine = position.coords.latitude + ',' + position.coords.longitude;
            carte.src = 'https://maps.google.com/maps?saddr=' + encodeURIComponent(origine) + '&daddr=' + encodeURIComponent(lieu) + '&output=embed';
            lien.href = urlNavigation(origine);
            bouton.disabled = false;
            bouton.innerHTML = libelleInitial;
            afficherActions();
        }, function () {
            // Position refusée ou indisponible : on propose l'itinéraire dans Google Maps.
            lien.href = urlNavigation();
            bouton.disabled = false;
            bouton.innerHTML = libelleInitial;
            afficherActions();
        }, { timeout: 10000, maximumAge: 300000 });
    });

    document.getElementById('btnMasquerItineraire').addEventListener('click', function () {
        carte.src = srcInitial;
        actions.style.display = 'none';
        bouton.style.display = '';
    });
});

@if($evenement->gratuit)
document.addEventListener('DOMContentLoaded', function() {
    const qty = document.getElementById('quantiteInputG');
    const hiddenQuantiteG = document.getElementById('hiddenQuantiteG');
    document.getElementById('qtyMinusG').addEventListener('click', function() {
        const v = parseInt(qty.value);
        if (v > 1) { qty.value = v - 1; hiddenQuantiteG.value = v - 1; }
    });
    document.getElementById('qtyPlusG').addEventListener('click', function() {
        const v = parseInt(qty.value);
        if (v < {{ max(1, $placesRestantes) }}) { qty.value = v + 1; hiddenQuantiteG.value = v + 1; }
    });
});
@else
// Panier : un compteur par billet, coordonnées juste en dessous, un seul récapitulatif ensuite.
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formAchat');
    if (!form) return;

    const PART_FRAIS = {{ $partFrais }};
    const QUANTITES_INITIALES = @json((object) $quantitesInitiales);
    const lignes = Array.from(form.querySelectorAll('[data-tarif]'));
    const btnPayer = document.getElementById('btnPayer');
    const libelle = btnPayer.querySelector('[data-libelle]');
    const barre = document.getElementById('barrePanier');
    const blocPromo = document.getElementById('blocPromo');
    const blocTotal = document.getElementById('blocTotal');

    const fmt = (n) => n <= 0 ? 'Gratuit' : new Intl.NumberFormat('fr-FR').format(n) + ' FCFA';
    const quantite = (ligne) => parseInt(ligne.querySelector('[data-input]').value, 10) || 0;

    function definirQuantite(ligne, valeur) {
        const max = parseInt(ligne.dataset.max, 10) || 0;
        const v = Math.max(0, Math.min(max, valeur));
        ligne.querySelector('[data-input]').value = v;
        const affichage = ligne.querySelector('[data-qte]');
        if (affichage) affichage.textContent = v;
        const moins = ligne.querySelector('[data-moins]');
        const plus = ligne.querySelector('[data-plus]');
        if (moins) moins.disabled = v <= 0;
        if (plus) plus.disabled = v >= max;
        ligne.classList.toggle('is-on', v > 0);
    }

    function rendre() {
        const nombre = lignes.reduce((s, l) => s + quantite(l), 0);
        const sousTotal = lignes.reduce((s, l) => s + quantite(l) * parseFloat(l.dataset.prix), 0);
        const frais = Math.round(sousTotal * PART_FRAIS) / 100;
        const total = Math.round(sousTotal + frais);
        document.querySelectorAll('[data-frais]').forEach((el) => { el.textContent = new Intl.NumberFormat('fr-FR').format(total - sousTotal) + ' FCFA'; });
        const texteNombre = nombre === 0 ? @json(__('Aucun billet choisi')) : nombre + ' ' + (nombre > 1 ? @json(__('billets')) : @json(__('billet')));
        document.querySelectorAll('[data-nombre]').forEach((el) => { el.textContent = texteNombre; });
        document.querySelectorAll('[data-total]').forEach((el) => { el.textContent = nombre === 0 ? '0 FCFA' : fmt(total); });

        // Barre mobile : avant tout choix, elle affiche le prix de départ et invite à prendre un billet
        if (nombre === 0) {
            barre.querySelector('[data-nombre]').textContent = @json(__('À partir de'));
            barre.querySelector('[data-total]').textContent = prixDepart > 0 ? fmt(prixDepart) : @json(__('Gratuit'));
        }

        libelle.textContent = nombre > 0 && total <= 0 ? @json(__('Réserver gratuitement')) : @json(__('Payer avec Mobile Money'));

        barre.classList.add('is-visible');
        document.body.classList.add('achat-barre-ouverte');
        barre.classList.toggle('est-vide', nombre === 0);
        majBoutonBarre();
    }

    // Bouton de la barre mobile : tant qu'il manque une information, il mène
    // au premier champ à remplir ; dès que tout est valide, il envoie
    // directement le formulaire (même validation que le bouton Payer).
    // Barre mobile : juste après l'image tant que cet endroit est à l'écran (ou plus bas),
    // puis fixée en bas de l'écran une fois qu'on a défilé au-delà.
    const emplacement = document.getElementById('barreEmplacement');
    if (emplacement && 'IntersectionObserver' in window) {
        emplacement.appendChild(barre);
        barre.classList.add('en-ligne');
        document.body.classList.add('achat-barre-en-ligne');
        new IntersectionObserver(function (entrees) {
            const e = entrees[0];
            const auDessus = !e.isIntersecting && e.boundingClientRect.top < 0;
            // On réserve la hauteur pour que la page ne saute pas quand la barre se détache
            emplacement.style.minHeight = auDessus ? barre.offsetHeight + 'px' : '';
            barre.classList.toggle('en-ligne', !auDessus);
            document.body.classList.toggle('achat-barre-en-ligne', !auDessus);
        }).observe(emplacement);
    }

    const btnBarre = document.getElementById('btnContinuerBarre');
    const libelleBarre = btnBarre.querySelector('[data-barre-libelle]');
    const iconeBarre = btnBarre.querySelector('[data-barre-icone]');
    const champsRequis = () => Array.from(form.querySelectorAll('input[required], select[required], textarea[required]'))
        .filter((c) => !c.disabled && c.type !== 'hidden');
    const premierChampManquant = () => champsRequis().find((c) => !c.checkValidity());

    // Prix le plus bas parmi les tarifs encore disponibles
    const disponibles = lignes.filter((l) => parseInt(l.dataset.max, 10) > 0);
    const prixDepart = Math.min(...(disponibles.length ? disponibles : lignes).map((l) => parseFloat(l.dataset.prix) || 0));

    function majBoutonBarre() {
        if (barre.classList.contains('est-vide')) {
            libelleBarre.textContent = barre.dataset.libelleDepart || @json(__('Acheter'));
            iconeBarre.className = 'bi bi-ticket-perforated ms-1';
            return;
        }
        const pret = !premierChampManquant();
        libelleBarre.textContent = pret ? libelle.textContent : @json(__('Continuer'));
        iconeBarre.className = pret ? 'bi bi-arrow-right ms-1' : 'bi bi-arrow-down ms-1';
    }
    form.addEventListener('input', majBoutonBarre);
    form.addEventListener('change', majBoutonBarre);

    form.addEventListener('click', function (e) {
        const bouton = e.target.closest('button');
        if (!bouton) return;
        const ligne = bouton.closest('[data-tarif]');
        if (bouton.hasAttribute('data-plus')) { definirQuantite(ligne, quantite(ligne) + 1); }
        if (bouton.hasAttribute('data-moins')) { definirQuantite(ligne, quantite(ligne) - 1); }
        rendre();
    });

    btnBarre.addEventListener('click', function () {
        // Aucun billet choisi : on descend jusqu'aux tarifs
        if (barre.classList.contains('est-vide')) {
            (disponibles[0] || lignes[0] || form).scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        const manquant = premierChampManquant();
        if (manquant) {
            manquant.scrollIntoView({ behavior: 'smooth', block: 'center' });
            manquant.focus({ preventScroll: true });
            return;
        }
        // Tout est rempli : on passe par le bouton Payer pour garder exactement
        // le même parcours (contrôles, état « Traitement… », envoi).
        btnPayer.click();
    });

    form.addEventListener('submit', function (e) {
        if (lignes.every((l) => quantite(l) === 0)) {
            e.preventDefault();
            alert(@json(__('Choisissez au moins un billet.')));
            return;
        }
        if (!form.checkValidity()) { e.preventDefault(); form.reportValidity(); return; }
        btnPayer.disabled = true;
        libelle.textContent = @json(__('Traitement…'));
    });

    // État initial : quantités restaurées après une erreur serveur.
    lignes.forEach((l) => definirQuantite(l, QUANTITES_INITIALES[l.dataset.tarif] || 0));
    rendre();
});

// Liste d'attente : fenêtre email + nombre de places, puis « Inscrit ».
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalListeAttente');
    const formAttente = document.getElementById('formListeAttente');
    if (!modal || !formAttente) return;

    const URL_ATTENTE = @json(route('evenements.liste-attente', $evenement));
    const CLE = (id) => 'pax-attente-{{ $evenement->id }}-' + id;
    const erreur = formAttente.querySelector('[data-attente-erreur]');
    const envoyer = formAttente.querySelector('[data-attente-envoyer]');
    let boutonCourant = null;

    const marquerInscrit = (bouton) => {
        bouton.textContent = 'Inscrit ✓';
        bouton.classList.add('is-inscrit');
        bouton.disabled = true;
        bouton.removeAttribute('data-bs-toggle');
    };
    document.querySelectorAll('[data-attente]').forEach((bouton) => {
        try { if (localStorage.getItem(CLE(bouton.closest('[data-tarif]').dataset.tarif))) marquerInscrit(bouton); } catch (e) { /* stockage indisponible */ }
    });

    modal.addEventListener('show.bs.modal', function (e) {
        boutonCourant = e.relatedTarget;
        const ligne = boutonCourant ? boutonCourant.closest('[data-tarif]') : null;
        if (!ligne) return;
        formAttente.querySelector('[name="tarif_id"]').value = ligne.dataset.tarif;
        modal.querySelector('[data-attente-tarif]').textContent = ligne.dataset.nom;
        erreur.classList.add('d-none');
    });

    formAttente.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!formAttente.checkValidity()) { formAttente.reportValidity(); return; }
        envoyer.disabled = true;
        envoyer.textContent = 'Envoi…';
        erreur.classList.add('d-none');
        try {
            const reponse = await fetch(URL_ATTENTE, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: new FormData(formAttente),
            });
            const donnees = await reponse.json().catch(() => ({}));
            if (!reponse.ok) {
                const premiere = donnees.errors ? Object.values(donnees.errors)[0][0] : (donnees.message || @json(__('Envoi impossible, réessayez.')));
                throw new Error(reponse.status === 429 ? @json(__('Trop de demandes, réessayez dans une minute.')) : premiere);
            }
            const tarifId = formAttente.querySelector('[name="tarif_id"]').value;
            try { localStorage.setItem(CLE(tarifId), '1'); } catch (err) { /* rien */ }
            if (boutonCourant) marquerInscrit(boutonCourant);
            bootstrap.Modal.getOrCreateInstance(modal).hide();
            formAttente.reset();
        } catch (err) {
            erreur.textContent = err.message;
            erreur.classList.remove('d-none');
        } finally {
            envoyer.disabled = false;
            envoyer.textContent = 'Envoyer';
        }
    });
});
@endif
</script>
@endsection
