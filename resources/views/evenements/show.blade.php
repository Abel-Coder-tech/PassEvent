@extends('layouts.app')

@section('title', $evenement->titre)

@section('page-title', $evenement->titre)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Tableau de bord</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.evenements.index') }}">Événements</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $evenement->titre }}</li>
@endsection

@section('topbar-actions')
<a href="{{ route('admin.tarifs.index', $evenement->id) }}" class="btn btn-secondary-custom me-2">
    <i class="bi bi-tag me-1"></i> <span class="btn-text">Gérer les tarifs</span>
</a>
@if($evenement->modificationGlobaleVerrouillee())
    <span class="badge text-bg-secondary me-2">Événement verrouillé</span>
@else
    <a href="{{ route('admin.evenements.edit', $evenement->id) }}" class="btn btn-secondary-custom me-2">
        <i class="bi bi-pencil me-1"></i> <span class="btn-text">Modifier</span>
    </a>
@endif
<a href="{{ route('admin.evenements.index') }}" class="btn btn-secondary-custom">
    <i class="bi bi-arrow-left me-1"></i> <span class="btn-text">Retour</span>
</a>
@endsection

@section('content')
<div class="page-content">
    <!-- Stats -->
<div class="row g-2 mb-4">
    <div class="col-6 col-md-3">
        <div class="metric-card" style="border-top-color: var(--vert);">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Tickets vendus</div>
                    <div class="metric-value">{{ $ventes }}</div>
                    <div class="metric-subtitle">{{ $billetsEnLigne }} en ligne · {{ $billetsPhysiques }} physiques</div>
                </div>
                <div class="metric-icon" style="background: rgba(18,151,110,0.1);">🎫</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="metric-card" style="border-top-color: var(--teal);">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Revenus</div>
                    <div class="metric-value" style="font-size: 1.5rem;">{{ number_format($revenus, 0, ',', ' ') }} F</div>
                </div>
                <div class="metric-icon" style="background: rgba(66,140,121,0.1);">💰</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="metric-card" style="border-top-color: var(--menthe);">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Places restantes</div>
                    <div class="metric-value">{{ $placesRestantes }}</div>
                </div>
                <div class="metric-icon" style="background: rgba(178,224,214,0.2);">👥</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="metric-card" style="border-top-color: var(--violet);">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Remplissage</div>
                    <div class="metric-value">{{ number_format($tauxRemplissage, 0) }}%</div>
                </div>
                <div class="metric-icon" style="background: rgba(123,63,160,0.1);">📊</div>
            </div>
        </div>
    </div>
</div>

<!-- Détails + billetterie -->
@php $afficherBilletterie = $evenement->statut === 'publié' || $evenement->statut === 'brouillon'; @endphp
<div class="row g-3 mb-4">
    <div class="{{ $afficherBilletterie ? 'col-lg-8' : 'col-12' }}">
        <div class="panel-card h-100">
            <div class="panel-card-header">
                <h5>Détails de l'événement</h5>
            </div>
            <div class="panel-card-body">
                @php
                    $badgeClass = match($evenement->statut) {
                        'publié' => 'badge-publie',
                        'brouillon' => 'status-brouillon',
                        'terminé' => 'status-termine',
                        'annulé' => 'badge bg-danger',
                        default => 'status-brouillon',
                    };
                    $typeLabel = match($evenement->type_evenement) { 'formation' => 'Formation', 'conference' => 'Conférence', default => 'Spectacle / Soirée' };
                    // Lien vers l'étape correspondante de l'assistant de modification
                    $lienEtape = $evenement->modificationGlobaleVerrouillee()
                        ? fn ($etape) => null
                        : fn ($etape) => route('admin.evenements.edit', $evenement->id) . '#' . $etape;
                @endphp
                <div class="ev-recap">
                    <div class="ev-rc ev-rc--principal">
                        <div class="ev-rc-h"><span>Événement</span>@include('evenements.partials.recap-modifier', ['lien' => $lienEtape('infos'), 'cible' => "l'événement"])</div>
                        @if($evenement->image)
                            <img src="{{ asset('storage/' . $evenement->image) }}" alt="Image de couverture" class="ev-rc-img">
                        @else
                            <div class="ev-rc-img ev-rc-img--vide">Aucune image</div>
                        @endif
                        <p class="fw-semibold">{{ $evenement->titre }}</p>
                        <p>{{ $typeLabel }}@if($evenement->categorie) · {{ $evenement->categorie }}@endif</p>
                        <p><span class="status-badge {{ $badgeClass }}">{{ ucfirst($evenement->statut) }}</span></p>
                    </div>
                    <div class="ev-rc-pile">
                        <div class="ev-rc">
                            <div class="ev-rc-h"><span>{{ $jours->count() > 1 ? 'Dates' : 'Date' }}</span>@include('evenements.partials.recap-modifier', ['lien' => $lienEtape('dates'), 'cible' => 'les dates'])</div>
                            @if($jours->count() > 1)
                                @foreach($jours as $jour)
                                    <p>{{ $jour->libelle() }} : {{ $jour->date_debut->format('d/m/Y à H:i') }}</p>
                                @endforeach
                            @else
                                <p>{{ $evenement->date_event->format('d/m/Y à H:i') }}</p>
                            @endif
                        </div>
                        <div class="ev-rc">
                            <div class="ev-rc-h"><span>Lieu et capacité</span>@include('evenements.partials.recap-modifier', ['lien' => $lienEtape('lieu'), 'cible' => 'le lieu et la capacité'])</div>
                            <p>{{ $evenement->lieu }}</p>
                            <p>{{ $evenement->capacite }} places en ligne</p>
                        </div>
                        <div class="ev-rc">
                            <div class="ev-rc-h"><span>Accès et ventes</span></div>
                            <p>{{ $evenement->gratuit ? 'Gratuit' : 'Payant' }}</p>
                            @unless($evenement->gratuit)
                                @php
                                    $partAch = \App\Services\CommissionAcheteur::partAcheteur($evenement);
                                    $partOrg = \App\Services\CommissionAcheteur::partOrganisateur($evenement);
                                    $pct = fn ($n) => rtrim(rtrim(number_format($n, 2, ',', ''), '0'), ',').' %';
                                @endphp
                                <p>Frais PaxEvent : {{ $partAch <= 0 ? $pct($partOrg).' à votre charge' : ($partOrg <= 0 ? $pct($partAch).' payés par l\'acheteur' : 'vous '.$pct($partOrg).', acheteur '.$pct($partAch)) }}</p>
                            @endunless
                            <p>
                                @if($evenement->billetteriePasOuverte())
                                    <span class="badge bg-danger">Ventes fermées</span>
                                @else
                                    <span class="badge bg-success">Ventes ouvertes</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    @if($evenement->description)
                        <div class="ev-rc ev-rc--large">
                            <div class="ev-rc-h"><span>Description</span>@include('evenements.partials.recap-modifier', ['lien' => $lienEtape('infos'), 'cible' => 'la description'])</div>
                            <p style="white-space: pre-line;">{{ $evenement->description }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @if($afficherBilletterie)
    <div class="col-lg-4">
        <div class="panel-card h-100">
            <div class="panel-card-header">
                <h5><i class="bi bi-door-open me-2" style="color: var(--violet);"></i>Billetterie</h5>
            </div>
            <div class="panel-card-body">
                @php $etatVente = $evenement->etatVenteOrganisateur(); @endphp
                @unless($evenement->organisateurEnCoursDeValidation())
                <div class="mb-3 p-2 rounded" style="font-size:0.84rem; {{ $etatVente['ouverte'] ? 'background:#e8f5ee;color:#1e6b43;' : 'background:var(--violet-pale);color:var(--violet-fonce);' }}">
                    <i class="bi {{ $etatVente['ouverte'] ? 'bi-check-circle-fill' : 'bi-info-circle-fill' }} me-1"></i>{{ $etatVente['raison'] }}
                </div>
                @endunless
                @if(session('warning'))
                    <div class="alert alert-warning py-2 mb-3" style="font-size:0.84rem;"><i class="bi bi-exclamation-triangle-fill me-1"></i>{{ session('warning') }}</div>
                @endif
                @if($evenement->organisateurEnCoursDeValidation())
                    <div class="p-2 rounded mb-3" style="font-size:0.84rem;background:var(--violet-pale);color:var(--violet-fonce);">
                        <i class="bi bi-hourglass-split me-1"></i>Billetterie disponible après la validation de votre profil par PaxEvent.
                    </div>
                    <button type="button" class="btn btn-secondary w-100 py-2" disabled style="opacity:.55;cursor:not-allowed;"><i class="bi bi-lock me-1"></i> Ouvrir la billetterie</button>
                @elseif($evenement->billetteriePasOuverte())
                    <p class="mb-2" style="font-size:0.85rem;">
                        <span class="badge" style="background:var(--gris-fonce);">Pas encore ouverte</span>
                        @if($evenement->billetterie_ouvre_le)
                            <span class="text-muted ms-1">ouverture le {{ $evenement->billetterie_ouvre_le->isoFormat('D MMM YYYY [à] HH[h]mm') }}</span>
                        @endif
                    </p>
                    <p class="text-muted" style="font-size:0.8rem;">Les visiteurs voient l'événement avec « Billetterie bientôt ouverte » et ne peuvent pas acheter.</p>
                    <form action="{{ route('admin.evenements.billetterie', $evenement->id) }}" method="POST" class="mb-2">
                        @csrf
                        <input type="hidden" name="action" value="ouvrir">
                        <button type="submit" class="btn btn-primary-custom w-100 py-2"><i class="bi bi-unlock me-1"></i> Ouvrir maintenant</button>
                    </form>
                    <form action="{{ route('admin.evenements.billetterie', $evenement->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="action" value="fermer">
                        <label class="form-label small fw-semibold mb-1" for="ouvre_le_modif">Ouverture automatique (facultatif)</label>
                        <input type="datetime-local" class="form-control form-control-sm mb-2 @error('ouvre_le') is-invalid @enderror" id="ouvre_le_modif" name="ouvre_le" value="{{ old('ouvre_le', $evenement->billetterie_ouvre_le?->format('Y-m-d\TH:i')) }}">
                        @error('ouvre_le') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror
                        <button type="submit" class="btn btn-secondary-custom w-100 btn-sm">Enregistrer la date</button>
                    </form>
                @else
                    <p class="mb-2" style="font-size:0.85rem;"><span class="badge bg-success">Ouverte</span></p>
                    <form action="{{ route('admin.evenements.billetterie', $evenement->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="action" value="fermer">
                        <label class="form-label small fw-semibold mb-1" for="ouvre_le">Réouverture automatique (facultatif)</label>
                        <input type="datetime-local" class="form-control form-control-sm mb-2 @error('ouvre_le') is-invalid @enderror" id="ouvre_le" name="ouvre_le" value="{{ old('ouvre_le') }}">
                        @error('ouvre_le') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror
                        <button type="submit" class="btn w-100 py-2 fw-semibold" style="border-radius:8px; border:1px solid var(--gris-fonce); color:var(--gris-fonce); background:transparent;">
                            <i class="bi bi-clock me-1"></i> Fermer la billetterie
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
    @endif
</div>

<!-- Tarifs + codes scan -->
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="panel-card h-100">
            <div class="panel-card-header">
                <h5><i class="bi bi-tag me-2" style="color: var(--violet);"></i>Tarifs</h5>
            </div>
            <div class="panel-card-body p-0">
                <div class="table-responsive">
                    <table class="table custom-table mb-0">
                        <thead>
                            <tr>
                                <th style="font-size: 0.75rem;">Catégorie</th>
                                <th style="font-size: 0.75rem;">Prix</th>
                                <th style="font-size: 0.75rem;">Dispo.</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tarifs as $tarif)
                                @php
                                    $stockTarif = $tarif->stockRestant();
                                    $restantesJour = $evenement->placesRestantesPourTarif($tarif);
                                    $dispoTarif = $stockTarif === null ? $restantesJour : min($stockTarif, $restantesJour);
                                @endphp
                                <tr>
                                    <td style="font-size: 0.82rem;">
                                        {{ $tarif->nom }}
                                        @if($tarif->jour)
                                            <small class="text-muted d-block" style="font-size:0.7rem;">
                                                {{ $tarif->jour->libelle() }} — {{ $tarif->jour->date_debut->isoFormat('ddd D MMM · HH:mm') }}
                                            </small>
                                        @elseif($jours->count() > 1)
                                            <small class="text-muted d-block" style="font-size:0.7rem;">Tous les jours (pack)</small>
                                        @endif
                                    </td>
                                    <td style="font-size: 0.82rem;">{{ number_format($tarif->prix, 0, ',', ' ') }} F</td>
                                    <td style="font-size: 0.82rem;">{{ $dispoTarif }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        {{-- Codes d'accès scan --}}
        <div class="panel-card h-100">
            <div class="panel-card-header">
                <h5><i class="bi bi-shield-lock me-2" style="color: var(--vert);"></i>Codes d'accès scan</h5>
            </div>
            <div class="panel-card-body">
                @if($scanAccessCodes->count() > 0)
                    <div class="mb-3" style="max-height: 200px; overflow-y: auto;">
                        @foreach($scanAccessCodes as $sac)
                            <div class="d-flex align-items-center justify-content-between py-2" style="border-bottom: 1px solid var(--gris-clair);">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <i class="bi bi-key" style="color: {{ $sac->actif ? 'var(--vert)' : 'var(--gris)' }}; font-size: 0.9rem;"></i>
                                    <code style="font-size: 0.82rem; letter-spacing: 1px;">{{ $sac->code }}</code>
                                    <button type="button" class="js-copier-code btn btn-sm p-0" data-code="{{ $sac->code }}" title="Copier le code" style="color: #999; font-size: 0.8rem; line-height: 1;">
                                        <i class="bi bi-clipboard"></i>
                                    </button>
                                    @if(!$sac->actif)
                                        <span class="badge bg-secondary" style="font-size: 0.6rem;">Inactif</span>
                                    @endif
                                </div>
                                <form action="{{ route('admin.evenements.scan-codes.destroy', [$evenement->id, $sac->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Supprimer ce code ? Les agents utilisant ce code perdront l\'accès au scan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm p-1" style="color: var(--gris);">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted mb-3" style="font-size: 0.82rem;">Aucun code d'accès généré. Générez un code pour permettre à vos agents de scanner les tickets.</p>
                @endif

                <form action="{{ route('admin.evenements.scan-codes.generate', $evenement->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-vert btn-sm w-100" style="border-radius: 8px;">
                        <i class="bi bi-plus-lg me-1"></i> Générer un code d'accès
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@if($jours->count() > 1)
        <div class="panel-card mb-4">
            <div class="panel-card-header">
                <h5><i class="bi bi-calendar3 me-2" style="color: var(--violet);"></i>Jours et jauges</h5>
            </div>
            <div class="panel-card-body p-0">
                <div class="table-responsive">
                    <table class="table custom-table mb-0">
                        <thead>
                            <tr>
                                <th style="font-size: 0.75rem;">Jour</th>
                                <th style="font-size: 0.75rem;">Date</th>
                                <th style="font-size: 0.75rem;">Capacité</th>
                                <th style="font-size: 0.75rem;">Jauge du jour</th>
                                <th style="font-size: 0.75rem;">Occupées</th>
                                <th style="font-size: 0.75rem;">Restantes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($jours as $jour)
                                @php
                                    $capaciteJour = $jour->capaciteEffective();
                                    $occupeesJour = $evenement->occupationJour($jour);
                                @endphp
                                <tr>
                                    <td class="fw-semibold" style="font-size:0.82rem;">
                                        {{ $jour->libelle() }}
                                        @if($jour->estTermine())
                                            <span class="badge bg-secondary ms-1" style="font-size:0.62rem;">Terminé</span>
                                        @endif
                                    </td>
                                    <td style="font-size:0.82rem;">{{ $jour->date_debut->isoFormat('ddd D MMM · HH:mm') }}</td>
                                    <td style="font-size:0.82rem;">
                                        {{ $capaciteJour }}
                                        @if($jour->capacite === null)
                                            <small class="text-muted d-block" style="font-size:0.68rem;">Défaut événement</small>
                                        @endif
                                    </td>
                                    <td style="font-size:0.82rem;">
                                        <form action="{{ route('admin.evenements.jours.capacite', [$evenement->id, $jour->id]) }}" method="POST" class="d-flex gap-1 align-items-center">
                                            @csrf
                                            <input type="number" name="capacite" class="form-control form-control-sm" style="width:90px;" min="1" value="{{ $jour->capacite }}" placeholder="{{ $evenement->capacite }}" title="Laisser vide pour utiliser la capacité de l'événement">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary" title="Enregistrer la jauge de ce jour">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>
                                    </td>
                                    <td style="font-size:0.82rem;">{{ $occupeesJour }}</td>
                                    <td style="font-size:0.82rem;">
                                        <span class="badge {{ max(0, $capaciteJour - $occupeesJour) > 0 ? 'bg-success' : 'bg-danger' }}">
                                            {{ max(0, $capaciteJour - $occupeesJour) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="fw-semibold" style="font-size:0.82rem;">
                                <td colspan="5">Total des jours à venir</td>
                                <td>
                                    <span class="badge {{ $placesRestantes > 0 ? 'bg-success' : 'bg-danger' }}">{{ $placesRestantes }}</span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
@endif

@if(!$evenement->gratuit)
        <div class="panel-card mb-4" id="coparrainage">
            <div class="panel-card-header">
                <h5><i class="bi bi-share me-2" style="color: var(--violet);"></i>Co-parrainage</h5>
            </div>
            <div class="panel-card-body">
                <div class="row g-3 align-items-start">
                <div class="col-lg-7">
                @if($evenement->co_parrainage_actif)
                    <p class="mb-2" style="font-size:0.85rem;">
                        <span class="badge bg-success">Activé</span>
                        <span class="badge bg-light text-dark border">
                            {{ rtrim(rtrim(number_format((float) $evenement->co_parrainage_pourcentage, 2, ',', ' '), '0'), ',') }} % / billet
                        </span>
                    </p>
                    <p class="text-muted" style="font-size:0.82rem;">Les affiliés peuvent générer un lien dédié et touchent ce pourcentage sur chaque billet vendu via ce lien.</p>
                    <form action="{{ route('admin.evenements.coparrainage', $evenement->id) }}" method="POST" onsubmit="return confirm('Désactiver le co-parrainage ? Tous les liens des affiliés cesseront de fonctionner.')">
                        @csrf
                        <button type="submit" class="btn py-2 fw-semibold" style="border-radius:8px; border:1px solid var(--danger); color: var(--danger); background:transparent;">
                            <i class="bi bi-x-circle me-1"></i> Désactiver le co-parrainage
                        </button>
                    </form>
                @else
                    @if($evenement->liens_affiliation_maintenus)
                        <p class="small mb-2"><i class="bi bi-info-circle me-1"></i>Les liens d'affiliation déjà partagés continuent de fonctionner, avec leur commission d'origine. Pour les arrêter, réactivez puis désactivez le co-parrainage.</p>
                    @endif
                    <p class="text-muted" style="font-size:0.82rem;">Ouvrez cet événement aux affiliés : ils touchent un pourcentage du prix de chaque billet vendu via leur lien.</p>
                    <form action="{{ route('admin.evenements.coparrainage', $evenement->id) }}" method="POST" class="d-flex gap-2 align-items-stretch" style="max-width: 420px;">
                        @csrf
                        <div class="input-group">
                            <input type="number" name="co_parrainage_pourcentage" class="form-control @error('co_parrainage_pourcentage') is-invalid @enderror"
                                   min="1" step="0.5" max="{{ $evenement->commissionNouvelleRegle() ? 100 - \App\Services\CommissionAcheteur::partOrganisateur($evenement) : 100 }}"
                                   value="{{ old('co_parrainage_pourcentage') }}" placeholder="ex. 10">
                            <span class="input-group-text">%</span>
                        </div>
                        <button type="submit" class="btn text-white fw-semibold flex-shrink-0 px-3" style="white-space:nowrap; border-radius:8px; background: var(--violet);">
                            <i class="bi bi-share me-1"></i> Activer
                        </button>
                    </form>
                    @error('co_parrainage_pourcentage') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    <div class="form-text mt-2">Répartition automatique : 75 % affilié / 25 % cashback acheteur. Les liens déjà créés prendront ce taux.</div>
                @endif
                </div>
                <div class="col-lg-5">
                <div class="alert alert-warning d-flex align-items-start gap-2 mb-0" style="border:none;background:var(--warning-pale);border-radius:12px;padding:0.75rem 1rem;border-left:4px solid var(--warning);">
                    <i class="bi bi-exclamation-triangle-fill" style="color:#8b6914;"></i>
                    <small style="color:#6c5b3a;">La commission de co-parrainage est <strong style="color:#8b6914;">à votre charge</strong> (l'organisateur) : elle est prélevée sur vos recettes. Elle n'est jamais facturée à l'acheteur du billet. Elle s'ajoute à votre part de la commission PaxEvent.</small>
                </div>
                </div>
                </div>
            </div>
        </div>
@endif
</div>
@endsection

@section('styles')
<style>
    /* Mêmes blocs que le récapitulatif de l'assistant de création */
    .ev-recap{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
    .ev-rc{border:1px solid var(--ligne);border-radius:12px;padding:14px 16px;min-width:0}
    .ev-rc-pile{display:flex;flex-direction:column;gap:14px;min-width:0}
    .ev-rc-pile .ev-rc{flex:1 0 auto}
    .ev-rc--large{grid-column:1 / -1}
    .ev-rc-h{display:flex;justify-content:space-between;align-items:center;gap:8px;font-weight:600;margin-bottom:6px;min-height:32px}
    .ev-rc p{margin:0;padding:7px 0;font-size:.85rem;color:#4a4453;line-height:1.45;overflow-wrap:anywhere}
    .ev-rc p + p{border-top:1px solid var(--ligne)}
    .ev-rc-img{display:block;width:100%;height:220px;object-fit:cover;border-radius:10px;margin:4px 0 10px}
    .ev-rc-img--vide{display:flex;align-items:center;justify-content:center;background:var(--violet-pale);color:var(--gris-fonce);font-size:.8rem}
    .panel-card .ev-rc-edit{display:inline-flex;align-items:center;gap:5px;border-radius:99px;background:var(--accent);color:var(--sombre);font-size:.78rem;font-weight:600;padding:5px 12px;min-height:32px;text-decoration:none}
    .panel-card .ev-rc-edit:hover{background:#f0c800}
    .ev-rc-edit:focus-visible{outline:3px solid rgba(84,38,128,.45);outline-offset:2px}
    @media (max-width:767.98px),(min-width:992px) and (max-width:1199.98px){.ev-recap{grid-template-columns:minmax(0,1fr)}}
</style>
@endsection
