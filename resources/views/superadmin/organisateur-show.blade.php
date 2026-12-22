@extends('superadmin.layouts.master')

@section('title', $user->nom . ' — Organisateur')
@section('page-title', $user->nom)

@section('content')
<div class="mb-3">
    <a href="{{ route('superadmin.organisateurs') }}" class="text-decoration-none small" style="color: var(--sa-primary);">
        <i class="bi bi-arrow-left"></i> Tous les organisateurs
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="sa-card h-100">
            <div class="sa-card-body text-center">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2"
                    style="width: 64px; height: 64px; background: rgba(107,63,160,0.1);">
                    <i class="bi bi-person" style="font-size: 2rem; color: var(--sa-primary);"></i>
                </div>
                <h5 class="fw-bold">{{ $user->nom }}</h5>
                <p class="text-muted small mb-2">{{ $user->email }}</p>
                @php
                    $badgeMap = ['actif' => 'success', 'bloque' => 'danger', 'rejete' => 'danger', 'en_attente' => 'warning', 'corrections_demandees' => 'warning', 'corrections_apportees' => 'info', 'incomplet' => 'secondary'];
                    $labelMap = ['actif' => 'Actif', 'bloque' => 'Bloqué', 'rejete' => 'Rejeté', 'en_attente' => 'En attente', 'corrections_demandees' => 'Corrections demandées', 'corrections_apportees' => 'Corrections apportées', 'incomplet' => 'Incomplet'];
                @endphp
                <span class="sa-badge sa-badge-{{ $badgeMap[$user->statut] ?? 'secondary' }} mb-2">
                    {{ $labelMap[$user->statut] ?? ucfirst($user->statut) }}
                </span>
                @php
                    $premierRappel = $user->premier_rappel_envoye_le
                        ?? ($user->rappel_profil_envoye_le ? \Illuminate\Support\Carbon::parse($user->rappel_profil_envoye_le) : null);
                @endphp
                @if($premierRappel)
                    <div class="small text-muted mt-1" title="Premier rappel automatique envoyé 10 minutes après l'inscription">
                        <i class="bi bi-bell me-1"></i> Rappelé le {{ $premierRappel->format('d/m/Y') }} à {{ $premierRappel->format('H:i') }}
                    </div>
                @endif
                @if($user->cree_par_paxevent)
                    <div class="small text-muted mt-1"><i class="bi bi-person-plus"></i> Compte créé par PaxEvent</div>
                @endif
                @if(auth('superadmin')->user()?->peut('organisateurs.gerer') && $user->statut !== 'rejete')
                    @if($user->mandat_actif)
                    <form action="{{ route('superadmin.organisateurs.gerer', $user) }}" method="POST" class="mt-3">
                        @csrf
                        <button type="submit" class="btn w-100 text-white fw-semibold" style="background:var(--sa-primary);border-radius:8px;">
                            <i class="bi bi-person-gear me-1"></i> Gérer l'organisateur
                        </button>
                    </form>
                    <div class="small text-muted mt-1">Ouvre son tableau de bord en son nom, avec accès limité.</div>
                    @else
                    <button type="button" class="btn w-100 fw-semibold mt-3" disabled style="border-radius:8px;">
                        <i class="bi bi-person-gear me-1"></i> Gérer l'organisateur
                    </button>
                    <div class="small text-muted mt-1">Autorisation à recueillir : voir le bloc « Autorisation de gestion ».</div>
                    @endif
                @endif
                @if($user->organisation)
                    <p class="small mb-0 mt-2"><i class="bi bi-building"></i> {{ $user->organisation }}</p>
                @endif
                @if($user->fonction)
                    <p class="small mb-0"><i class="bi bi-person-badge"></i> Fonction : {{ $user->fonction }}</p>
                @endif
                @if($user->telephone)
                    <p class="small mb-0"><i class="bi bi-telephone"></i> {{ $user->telephone }}</p>
                @endif
                @if($user->type)
                    <p class="small mb-0 mt-1"><i class="bi bi-tag"></i> {{ $user->type_libelle }}</p>
                @endif
                @if($user->document_justificatif)
                    <div class="mt-3 pt-2 border-top">
                        <a href="{{ asset('storage/' . $user->document_justificatif) }}" target="_blank" class="btn btn-sm text-white fw-semibold" style="background:var(--sa-primary);border-radius:6px;text-decoration:none;">
                            <i class="bi bi-eye me-1"></i> Justificatif
                        </a>
                        <a href="{{ asset('storage/' . $user->document_justificatif) }}" download class="btn btn-sm" style="border:1px solid #ddd;border-radius:6px;text-decoration:none;color:#666;">
                            <i class="bi bi-download"></i>
                        </a>
                        @if($user->numero_cip)
                            <div class="mt-2 small text-muted"><i class="bi bi-person-vcard me-1"></i> N° CIP : <strong>{{ $user->numero_cip }}</strong></div>
                        @endif
                        @if($user->numero_rc)
                            <div class="mt-1 small text-muted"><i class="bi bi-briefcase me-1"></i> N° RC / Récépissé : <strong>{{ $user->numero_rc }}</strong></div>
                        @endif
                        @if($user->document_cip)
                            <div class="mt-2">
                                <a href="{{ asset('storage/' . $user->document_cip) }}" target="_blank" class="btn btn-sm text-white fw-semibold" style="background:var(--sa-primary);border-radius:6px;text-decoration:none;">
                                    <i class="bi bi-person-vcard me-1"></i> CIP représentant
                                </a>
                                <a href="{{ asset('storage/' . $user->document_cip) }}" download class="btn btn-sm" style="border:1px solid #ddd;border-radius:6px;text-decoration:none;color:#666;">
                                    <i class="bi bi-download"></i>
                                </a>
                            </div>
                        @endif
                        <div class="mt-2">
                            <a href="{{ route('superadmin.organisateurs.contrat', $user) }}" target="_blank" class="btn btn-sm text-white fw-semibold" style="background:#2e7d4f;border-radius:6px;text-decoration:none;">
                                <i class="bi bi-file-earmark-pdf me-1"></i> Voir le contrat
                            </a>
                        </div>
                    </div>
                @endif
                @if($user->signature)
                    <div class="mt-2">
                        <a href="{{ asset('storage/' . $user->signature) }}" target="_blank" class="btn btn-sm text-white fw-semibold" style="background:var(--sa-primary);border-radius:6px;text-decoration:none;">
                            <i class="bi bi-pen me-1"></i> Signature
                        </a>
                        <a href="{{ asset('storage/' . $user->signature) }}" download class="btn btn-sm" style="border:1px solid #ddd;border-radius:6px;text-decoration:none;color:#666;">
                            <i class="bi bi-download"></i>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-8">
        @if(auth('superadmin')->user()?->peut('organisateurs.gerer'))
        <div class="sa-card mb-3">
            <div class="sa-card-header"><span><i class="bi bi-shield-check me-2"></i>Autorisation de gestion</span></div>
            <div class="sa-card-body">
                @if($user->mandat_actif)
                    @php $modes = ['organisateur' => 'accordée en ligne par l\'organisateur', 'creation_paxevent' => 'accordée à la création du compte par PaxEvent', 'paxevent_recueilli' => 'recueillie par PaxEvent (justificatif signé)']; @endphp
                    <p class="small mb-2"><span class="sa-badge sa-badge-success">Autorisée</span>
                        {{ $modes[$user->mandat_mode] ?? '' }}, le {{ $user->mandat_accorde_le?->isoFormat('D MMM YYYY [à] HH[h]mm') }}@if($user->mandat_enregistre_par && $user->mandat_mode !== 'organisateur') ({{ $user->mandat_enregistre_par }})@endif.
                    </p>
                    <div class="d-flex gap-2 flex-wrap align-items-center">
                        @if($user->mandat_pdf_chemin || $user->mandat_justificatif_chemin)
                            <a href="{{ route('superadmin.organisateurs.mandat.voir', $user) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Voir la déclaration</a>
                        @endif
                        @if($user->mandat_justificatif_chemin && $user->mandat_pdf_chemin)
                            <a href="{{ route('superadmin.organisateurs.mandat.justificatif', $user) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Voir le justificatif signé</a>
                        @endif
                        <form action="{{ route('superadmin.organisateurs.mandat.retirer', $user) }}" method="POST" class="d-inline" onsubmit="return confirm('Enregistrer le retrait de l\'autorisation demandé par l\'organisateur ?')">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-danger">Enregistrer un retrait demandé</button>
                        </form>
                    </div>
                @else
                    <p class="small mb-2"><span class="sa-badge sa-badge-warning">À recueillir</span>
                        @if($user->mandat_retire_le) Retirée le {{ $user->mandat_retire_le->isoFormat('D MMM YYYY [à] HH[h]mm') }} ({{ $user->mandat_retire_par }}). @endif
                        PaxEvent ne peut gérer ce compte qu'avec l'accord de l'organisateur.</p>
                    <ul class="small mb-2">
                        <li>L'organisateur peut l'activer en un clic depuis son tableau de bord (Paramètres), ou</li>
                        <li>vous recueillez sa déclaration signée : <a href="{{ route('superadmin.organisateurs.mandat.modele', $user) }}" target="_blank">télécharger le modèle à signer</a>, puis joignez la version signée.</li>
                    </ul>
                    <form action="{{ route('superadmin.organisateurs.mandat.enregistrer', $user) }}" method="POST" enctype="multipart/form-data" class="d-flex gap-2 align-items-center flex-wrap">
                        @csrf
                        <input type="file" name="justificatif" class="form-control form-control-sm" style="max-width:260px;" accept=".pdf,.jpg,.jpeg,.png" required>
                        <button type="submit" class="btn btn-sm btn-primary">Enregistrer l'autorisation</button>
                    </form>
                @endif
            </div>
        </div>
        <div class="sa-card mb-3">
            <div class="sa-card-header"><span><i class="bi bi-file-earmark-text me-2"></i>Contrat de prestation</span></div>
            <div class="sa-card-body">
                @if($user->contrat_chemin)
                    <p class="small mb-2">Contrat figé le <strong>{{ $user->contrat_genere_le?->isoFormat('D MMM YYYY [à] HH[h]mm') }}</strong>.
                        <a href="{{ route('superadmin.organisateurs.contrat.fige', $user) }}" target="_blank">Voir le PDF</a></p>
                @else
                    <p class="small text-muted mb-2">Aucun contrat figé. Il est généré à la finalisation du profil, ou ici à la demande.</p>
                @endif
                <form action="{{ route('superadmin.organisateurs.contrat.figer', $user) }}" method="POST" class="d-inline"
                      @if($user->contrat_chemin) onsubmit="return confirm('Régénérer le contrat avec les informations et taux actuels ? L\'ancienne copie ne sera plus servie.')" @endif>
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $user->contrat_chemin ? 'Régénérer le contrat' : 'Générer le contrat' }}</button>
                </form>
                @if($user->contrat_chemin)
                    <hr>
                    @if($user->contrat_transmis_le)
                        <p class="small mb-2"><i class="bi bi-send-check text-success me-1"></i> Transmis le {{ $user->contrat_transmis_le->isoFormat('D MMM YYYY [à] HH[h]mm') }} par {{ $user->contrat_transmis_canal }} ({{ $user->contrat_transmis_par }}).</p>
                    @endif
                    <form action="{{ route('superadmin.organisateurs.contrat.transmis', $user) }}" method="POST" class="d-flex gap-2 align-items-center flex-wrap mb-2">
                        @csrf
                        <select name="canal" class="form-select form-select-sm" style="max-width:170px;">
                            <option value="email">Par email</option>
                            <option value="whatsapp">Par WhatsApp</option>
                            <option value="autre">Autre moyen</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary">Marquer comme transmis</button>
                    </form>
                    <form action="{{ route('superadmin.organisateurs.contrat.signe', $user) }}" method="POST" enctype="multipart/form-data" class="d-flex gap-2 align-items-center flex-wrap">
                        @csrf
                        <input type="file" name="contrat_signe" class="form-control form-control-sm" style="max-width:260px;" accept=".pdf,.jpg,.jpeg,.png" required>
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Enregistrer le contrat signé</button>
                        @if($user->contrat_signe_chemin)
                            <a href="{{ route('superadmin.organisateurs.contrat.signe.voir', $user) }}" target="_blank" class="small">Voir le contrat signé</a>
                        @endif
                    </form>
                @endif
            </div>
        </div>
        @endif
        <div class="row g-2">
            <div class="col-6 col-md-3">
                <div class="sa-card text-center py-3">
                    <div class="fw-bold fs-4" style="color: var(--sa-primary);">{{ $evenements->count() }}</div>
                    <small class="text-muted">Événements</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="sa-card text-center py-3">
                    <div class="fw-bold fs-4" style="color: var(--sa-success);">{{ number_format($totalTickets, 0, ',', ' ') }}</div>
                    <small class="text-muted">Tickets vendus</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="sa-card text-center py-3">
                    <div class="fw-bold fs-4" style="color: #3498db;">{{ number_format($totalRecettes, 0, ',', ' ') }} F</div>
                    <small class="text-muted">Revenus totaux</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="sa-card text-center py-3">
                    <div class="fw-bold fs-4" style="color: #f39c12;">{{ $aujourdhui }}</div>
                    <small class="text-muted">Aujourd'hui</small>
                </div>
            </div>
        </div>

        <div class="row g-2 mt-2">
            <div class="col-6 col-md-4">
                <div class="sa-card text-center py-2">
                    <div class="fw-bold" style="color: var(--sa-primary);">{{ $agentsScan }}</div>
                    <small class="text-muted">Agents scan</small>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="sa-card text-center py-2">
                    <div class="fw-bold" style="color: var(--sa-success);">{{ $agentsVente }}</div>
                    <small class="text-muted">Agents vente</small>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="sa-card text-center py-2">
                    <div class="fw-bold" style="color: #3498db;">{{ $scansAujourdhui }}</div>
                    <small class="text-muted">Scans aujourd'hui</small>
                </div>
            </div>
        </div>
    </div>
</div>

@include('superadmin.partials.bilan-financier', ['bilan' => $bilan, 'solde' => $solde])

    {{-- Historique complet des retraits de l'organisateur (jamais supprimé) --}}
    <div class="sa-card mb-4">
        <div class="sa-card-header">
            <span><i class="bi bi-clock-history me-2" style="color: var(--sa-primary);"></i>Historique des retraits</span>
            <span class="d-flex align-items-center gap-2">
                <span class="text-muted" style="font-size:0.78rem;">
                    {{ $retraitsHistorique->count() }} demande{{ $retraitsHistorique->count() > 1 ? 's' : '' }} ·
                    payé : {{ number_format($solde['retraitsPayes'], 0, ',', ' ') }} F
                </span>
                @if(Route::has('superadmin.organisateurs.retraits-excel') && auth('superadmin')->user()?->estSuperAdmin())
                <a href="{{ route('superadmin.organisateurs.retraits-excel', $user) }}" class="sa-btn sa-btn-sm sa-btn-success" style="text-decoration:none;">
                    <i class="bi bi-file-earmark-excel me-1"></i> Télécharger (Excel)
                </a>
                @endif
            </span>
        </div>
        <div class="sa-card-body p-0">
            <div class="table-responsive">
                <table class="sa-table mb-0">
                    <thead>
                        <tr><th>Demandé le</th><th>Montant</th><th>Bénéficiaire</th><th>Réseau / numéro</th><th>Statut</th><th>Traité le</th><th>Note</th></tr>
                    </thead>
                    <tbody>
                        @forelse($retraitsHistorique as $retrait)
                            @php
                                $couleurs = ['payé' => 'sa-badge-success', 'rejeté' => 'sa-badge-danger', 'en_cours' => 'sa-badge-warning', 'en_attente' => 'sa-badge-warning'];
                                $libelles = ['payé' => 'Payé', 'rejeté' => 'Rejeté', 'en_cours' => 'En cours', 'en_attente' => 'En attente', 'approuvé' => 'Approuvé'];
                            @endphp
                            <tr>
                                <td style="font-size:0.78rem;">{{ $retrait->created_at?->isoFormat('D MMM YYYY HH:mm') }}</td>
                                <td class="fw-bold">{{ number_format($retrait->montant, 0, ',', ' ') }} F</td>
                                <td>{{ $retrait->nom }}</td>
                                <td style="font-size:0.8rem;">{{ strtoupper((string) $retrait->reseau) }} · {{ $retrait->mobile }}</td>
                                <td><span class="sa-badge {{ $couleurs[$retrait->status] ?? '' }}">{{ $libelles[$retrait->status] ?? ucfirst((string) $retrait->status) }}</span></td>
                                <td style="font-size:0.78rem;">{{ $retrait->processed_at?->isoFormat('D MMM YYYY HH:mm') ?? '—' }}</td>
                                <td style="font-size:0.78rem;max-width:220px;">{{ $retrait->admin_notes ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-3">Aucune demande de retrait.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="sa-card mb-4">
        <div class="sa-card-header">
            <span><i class="bi bi-cash-coin me-2" style="color: var(--sa-primary);"></i>Ventes espèces</span>
            <span class="text-muted" style="font-size:0.8rem;">Spécifique événement &gt; dashboard &gt; règle auto (15 %)</span>
        </div>
        <div class="sa-card-body">
            <form action="{{ route('superadmin.organisateurs.vente-especes', $user) }}" method="POST">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Portée</label>
                        <select name="portee" class="sa-form-control" data-portee="especesEvenementField">
                            <option value="dashboard">Tout le dashboard</option>
                            <option value="evenement">Un événement précis</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-none" id="especesEvenementField">
                        <label class="form-label small fw-semibold mb-1">Événement <span class="text-danger">*</span></label>
                        <select name="evenement_id" class="sa-form-control">
                            <option value="">-- Choisir un événement --</option>
                            @foreach($evenements as $ev)
                                <option value="{{ $ev->id }}">{{ $ev->titre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Politique</label>
                        <select name="ventes_especes" class="sa-form-control">
                            <option value="auto">Auto (règle 15 %)</option>
                            <option value="toujours">Toujours autorisées</option>
                            <option value="jamais">Jamais (bloquées)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="sa-btn sa-btn-primary w-100"><i class="bi bi-check-lg"></i>Mettre à jour</button>
                    </div>
                </div>
            </form>

            @php
                $labelsEspeces = [null => 'Auto (règle 15 %)', '' => 'Auto (règle 15 %)', 'toujours' => 'Toujours', 'jamais' => 'Jamais'];
                $especesParEvenement = $evenements->filter(fn($ev) => $ev->ventes_especes !== null);
            @endphp
            @if($user->ventes_especes !== null || $especesParEvenement->isNotEmpty())
            <div class="table-responsive mt-3">
                <table class="sa-table">
                    <thead>
                        <tr><th>Portée</th><th>Politique</th><th></th></tr>
                    </thead>
                    <tbody>
                        @if($user->ventes_especes !== null)
                        <tr>
                            <td><strong>Tout le dashboard</strong> <span class="sa-badge sa-badge-secondary ms-1">global</span></td>
                            <td>{{ $labelsEspeces[$user->ventes_especes] ?? $user->ventes_especes }}</td>
                            <td class="text-end">
                                <form action="{{ route('superadmin.organisateurs.controle-reset', $user) }}" method="POST" onsubmit="return confirm('Réinitialiser la politique vente espèces du dashboard ?')">
                                    @csrf
                                    <input type="hidden" name="champ" value="ventes_especes">
                                    <input type="hidden" name="niveau" value="dashboard">
                                    <button type="submit" class="sa-btn sa-btn-secondary" title="Réinitialiser"><i class="bi bi-arrow-counterclockwise"></i></button>
                                </form>
                            </td>
                        </tr>
                        @endif
                        @foreach($especesParEvenement as $ev)
                        <tr>
                            <td><strong>{{ Str::limit($ev->titre, 30) }}</strong></td>
                            <td>{{ $labelsEspeces[$ev->ventes_especes] ?? $ev->ventes_especes }}</td>
                            <td class="text-end">
                                <form action="{{ route('superadmin.organisateurs.controle-reset', $user) }}" method="POST" onsubmit="return confirm('Réinitialiser la politique vente espèces de cet événement ?')">
                                    @csrf
                                    <input type="hidden" name="champ" value="ventes_especes">
                                    <input type="hidden" name="niveau" value="evenement">
                                    <input type="hidden" name="evenement_id" value="{{ $ev->id }}">
                                    <button type="submit" class="sa-btn sa-btn-secondary" title="Réinitialiser"><i class="bi bi-arrow-counterclockwise"></i></button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <p class="text-muted small mb-0 mt-3">
                <i class="bi bi-info-circle me-1"></i>
                Aucun réglage : la règle auto (15 % de la capacité vendue en ligne) s'applique sur tous les événements.
            </p>
            @endif
        </div>
    </div>

    <div class="sa-card mb-4">
        <div class="sa-card-header">
            <span><i class="bi bi-percent me-2" style="color: var(--sa-primary);"></i>Commission e-ticket (événements créés avant le 17/12/2026)</span>
            <span class="text-muted" style="font-size:0.8rem;">Les nouveaux événements sont à {{ rtrim(rtrim(number_format(\App\Services\CommissionAcheteur::taux(), 2, ',', ''), '0'), ',') }} %. Ordre : événement &gt; dashboard &gt; défaut {{ rtrim(rtrim(number_format(\App\Models\Setting::commissionParDefaut(), 2, ',', ''), '0'), ',') }} %</span>
        </div>
        <div class="sa-card-body">
            <form action="{{ route('superadmin.organisateurs.commission', $user) }}" method="POST">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Portée</label>
                        <select name="portee" class="sa-form-control" data-portee="commissionEvenementField">
                            <option value="dashboard">Tout le dashboard</option>
                            <option value="evenement">Un événement précis</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-none" id="commissionEvenementField">
                        <label class="form-label small fw-semibold mb-1">Événement <span class="text-danger">*</span></label>
                        <select name="evenement_id" class="sa-form-control">
                            <option value="">-- Choisir un événement --</option>
                            @foreach($evenements as $ev)
                                <option value="{{ $ev->id }}">{{ $ev->titre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Commission (%)</label>
                        <input type="number" name="commission_pourcentage" class="sa-form-control" min="0" max="5" step="0.5" placeholder="Défaut : {{ rtrim(rtrim(number_format(\App\Models\Setting::commissionParDefaut(), 2, ',', ''), '0'), ',') }} %">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="sa-btn sa-btn-primary w-100"><i class="bi bi-check-lg"></i>Mettre à jour</button>
                    </div>
                </div>
            </form>

            <form action="{{ route('superadmin.organisateurs.commission-physique', $user) }}" method="POST" class="mt-3 pt-3 border-top">
                @csrf
                <div class="d-flex flex-nowrap gap-3 align-items-center overflow-auto">
                    <label for="commission_physique" class="form-label small fw-semibold mb-0 flex-shrink-0" style="white-space:nowrap;">Commission des tickets physiques (%)</label>
                    <input type="number" id="commission_physique" name="commission_physique" class="sa-form-control" style="width:180px; min-width:180px; flex:0 0 180px;" min="0" max="100" step="0.01" value="{{ old('commission_physique', $user->commission_physique) }}" placeholder="Défaut : 3 % fixe">
                    <button type="submit" class="sa-btn sa-btn-primary flex-shrink-0"><i class="bi bi-check-lg"></i> Mettre à jour</button>
                </div>
            </form>

            @php
                $commissionsParEvenement = $evenements->filter(fn($ev) => $ev->commission_pourcentage !== null);
                $labelCommission = fn($v) => $v === null || $v === '' ? 'Défaut ('.rtrim(rtrim(number_format(\App\Models\Setting::commissionParDefaut(), 2, ',', ''), '0'), ',').' %'.')' : number_format((float) $v, 1, ',', ' ') . ' %';
            @endphp
            @if($user->commission_pourcentage !== null || $commissionsParEvenement->isNotEmpty())
            <div class="table-responsive mt-3">
                <table class="sa-table">
                    <thead>
                        <tr><th>Portée</th><th>Commission</th><th></th></tr>
                    </thead>
                    <tbody>
                        @if($user->commission_pourcentage !== null)
                        <tr>
                            <td><strong>Tout le dashboard</strong> <span class="sa-badge sa-badge-secondary ms-1">global</span></td>
                            <td>{{ $labelCommission($user->commission_pourcentage) }}</td>
                            <td class="text-end">
                                <form action="{{ route('superadmin.organisateurs.controle-reset', $user) }}" method="POST" onsubmit="return confirm('Réinitialiser la commission du dashboard ?')">
                                    @csrf
                                    <input type="hidden" name="champ" value="commission_pourcentage">
                                    <input type="hidden" name="niveau" value="dashboard">
                                    <button type="submit" class="sa-btn sa-btn-secondary" title="Réinitialiser"><i class="bi bi-arrow-counterclockwise"></i></button>
                                </form>
                            </td>
                        </tr>
                        @endif
                        @foreach($commissionsParEvenement as $ev)
                        <tr>
                            <td><strong>{{ Str::limit($ev->titre, 30) }}</strong></td>
                            <td>{{ $labelCommission($ev->commission_pourcentage) }}</td>
                            <td class="text-end">
                                <form action="{{ route('superadmin.organisateurs.controle-reset', $user) }}" method="POST" onsubmit="return confirm('Réinitialiser la commission de cet événement ?')">
                                    @csrf
                                    <input type="hidden" name="champ" value="commission_pourcentage">
                                    <input type="hidden" name="niveau" value="evenement">
                                    <input type="hidden" name="evenement_id" value="{{ $ev->id }}">
                                    <button type="submit" class="sa-btn sa-btn-secondary" title="Réinitialiser"><i class="bi bi-arrow-counterclockwise"></i></button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <p class="text-muted small mb-0 mt-3">
                <i class="bi bi-info-circle me-1"></i>
                Aucun réglage : la commission par défaut ({{ rtrim(rtrim(number_format(\App\Models\Setting::commissionParDefaut(), 2, ',', ''), '0'), ',') }} %) s'applique sur tous les événements.
            </p>
            @endif
        </div>
    </div>

    <div class="sa-card mb-4">
        <div class="sa-card-header">
            <span><i class="bi bi-people me-2" style="color: var(--sa-primary);"></i>Attributions d'agents (scan / vente)</span>
            <span class="text-muted" style="font-size:0.8rem;">0 = illimité &mdash; spécifique événement &gt; dashboard &gt; défaut</span>
        </div>
        <div class="sa-card-body">
            <form action="{{ route('superadmin.organisateurs.attribuer-agents', $user) }}" method="POST">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Portée</label>
                        <select name="portee" class="sa-form-control" data-portee="evenementField">
                            <option value="dashboard">Tout le dashboard</option>
                            <option value="evenement">Un événement précis</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-none" id="evenementField">
                        <label class="form-label small fw-semibold mb-1">Événement <span class="text-danger">*</span></label>
                        <select name="evenement_id" class="sa-form-control">
                            <option value="">-- Choisir un événement --</option>
                            @foreach($evenements as $ev)
                                <option value="{{ $ev->id }}">{{ $ev->titre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Agents scan</label>
                        <input type="number" name="nb_agents_scan" class="sa-form-control" min="0" value="2">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Agents vente</label>
                        <input type="number" name="nb_agents_vente" class="sa-form-control" min="0" value="2">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="sa-btn sa-btn-primary w-100"><i class="bi bi-check-lg"></i>Mettre à jour</button>
                    </div>
                </div>
            </form>

            @if($attributions->isNotEmpty())
            <div class="table-responsive mt-3">
                <table class="sa-table">
                    <thead>
                        <tr><th>Portée</th><th>Agents scan</th><th>Agents vente</th><th>Utilisation</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($attributions as $attr)
                        <tr>
                            <td>
                                <strong>{{ $attr->evenement_id ? Str::limit($attr->evenement?->titre ?? 'Événement', 28) : 'Tout le dashboard' }}</strong>
                                @if(!$attr->evenement_id)
                                    <span class="sa-badge sa-badge-secondary ms-1">global</span>
                                @endif
                            </td>
                            <td>{{ $attr->nbAgentsScan() ?? 'Illimité' }}</td>
                            <td>{{ $attr->nbAgentsVente() ?? 'Illimité' }}</td>
                            <td>
                                @php
                                    $okScan = $attr->nbAgentsScan() === null || $attr->usage_scan <= $attr->nbAgentsScan();
                                    $okVente = $attr->nbAgentsVente() === null || $attr->usage_vente <= $attr->nbAgentsVente();
                                @endphp
                                <span class="sa-badge {{ $okScan ? 'sa-badge-success' : 'sa-badge-danger' }}">scan {{ $attr->usage_scan }}/{{ $attr->nbAgentsScan() ?? '∞' }}</span>
                                <span class="sa-badge {{ $okVente ? 'sa-badge-success' : 'sa-badge-danger' }}">vente {{ $attr->usage_vente }}/{{ $attr->nbAgentsVente() ?? '∞' }}</span>
                            </td>
                            <td class="text-end">
                                <form action="{{ route('superadmin.organisateurs.attribution-supprimer', $attr) }}" method="POST"
                                    onsubmit="return confirm('Supprimer cette attribution ?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="sa-btn sa-btn-danger" title="Supprimer l'attribution"><i class="bi bi-trash"></i>Supprimer</button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <p class="text-muted small mb-0 mt-3">
                <i class="bi bi-info-circle me-1"></i>
                Aucune attribution. Défauts appliqués : 2 agents de scan et 2 agents de vente par événement (ou la valeur du contrôle événement).
            </p>
            @endif
        </div>
    </div>

    <div class="sa-card mb-4">
        <div class="sa-card-header">
            <span><i class="bi bi-shield-exclamation me-2" style="color: var(--sa-danger);"></i>Actions</span>
            <span class="text-muted" style="font-size:0.8rem;">Modération et communication</span>
        </div>
        <div class="sa-card-body">
            <div class="d-flex flex-wrap gap-2 mb-3">
                @if(in_array($user->statut, ['en_attente', 'incomplet', 'corrections_demandees', 'corrections_apportees']))
                    <form action="{{ route('superadmin.organisateurs.approuver', $user) }}" method="POST" onsubmit="return confirm('Approuver {{ $user->nom }} ?')">
                        @csrf
                        <button type="submit" class="sa-btn sa-btn-primary"><i class="bi bi-check-lg"></i> Approuver</button>
                    </form>
                    <button class="sa-btn sa-btn-warning" onclick="document.getElementById('correctionsModal').style.display='flex'">
                        <i class="bi bi-pencil-square"></i> Demander des corrections
                    </button>
                    <button class="sa-btn sa-btn-danger" onclick="document.getElementById('rejetModal').style.display='flex'">
                        <i class="bi bi-x-lg"></i> Rejeter
                    </button>
                @endif
                @if($user->statut === 'incomplet')
                    <form action="{{ route('superadmin.organisateurs.rappel', $user) }}" method="POST" onsubmit="return confirm('Envoyer un rappel à {{ $user->nom }} pour compléter son profil ?')">
                        @csrf
                        <button type="submit" class="sa-btn sa-btn-primary"><i class="bi bi-bell"></i> Envoyer un rappel</button>
                    </form>
                @endif
                @if($user->statut === 'actif')
                    <form action="{{ route('superadmin.organisateurs.suspendre', $user) }}" method="POST" onsubmit="return confirm('Suspendre {{ $user->nom }} ? Ses événements seront annulés.')">
                        @csrf
                        <button type="submit" class="sa-btn sa-btn-danger"><i class="bi bi-pause-fill"></i> Suspendre</button>
                    </form>
                @elseif(in_array($user->statut, ['bloque', 'rejete']))
                    <form action="{{ route('superadmin.organisateurs.reactiver', $user) }}" method="POST" onsubmit="return confirm('Réactiver {{ $user->nom }} ?{{ $user->statut === 'bloque' ? ' Ses événements annulés seront republiés.' : '' }}')">
                        @csrf
                        <button type="submit" class="sa-btn sa-btn-success"><i class="bi bi-play-fill"></i> Réactiver</button>
                    </form>
                @endif
                <form action="{{ route('superadmin.organisateurs.supprimer', $user) }}" method="POST" onsubmit="return confirm('Mettre {{ $user->nom }} à la corbeille ? Il ne pourra plus se connecter et ses événements seront masqués. Vous pourrez le restaurer depuis la corbeille.')">
                    @csrf
                    <button type="submit" class="sa-btn sa-btn-danger"><i class="bi bi-trash"></i> Supprimer</button>
                </form>
            </div>
            <hr style="margin:0.75rem 0;border-color:#eee;">
            <h6 style="font-size:0.85rem;font-weight:700;margin-bottom:0.5rem;color:var(--sa-primary);">
                <i class="bi bi-envelope me-1"></i> Envoyer un email
            </h6>
            <form action="{{ route('superadmin.organisateurs.email', $user) }}" method="POST">
                @csrf
                <div class="mb-2">
                    <input type="text" name="sujet" class="sa-form-control" placeholder="Sujet" required>
                </div>
                <div class="mb-2">
                    <textarea name="message" class="sa-form-control" rows="3" placeholder="Votre message..." required style="resize:vertical;"></textarea>
                </div>
                <button type="submit" class="sa-btn sa-btn-primary"><i class="bi bi-send"></i> Envoyer</button>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="sa-card">
            <div class="sa-card-header">
                <span><i class="bi bi-calendar-event me-2" style="color: var(--sa-primary);"></i>Événements</span>
            </div>
            <div class="sa-card-body p-0">
                <table class="sa-table">
                    <thead>
                        <tr><th>Titre</th><th>Date</th><th>Tickets</th><th>Revenus</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                        @forelse($evenements as $ev)
                        <tr>
                            <td><strong><a href="{{ route('superadmin.evenements.voir', $ev) }}" class="text-decoration-none" style="color: var(--sa-primary);">{{ $ev->titre }}</a></strong></td>
                            <td style="font-size:0.78rem;">{{ $ev->date_event->isoFormat('D MMM YYYY') }}</td>
                            <td>{{ $ev->tickets_vendus }} / {{ $ev->capacite }}</td>
                            <td>{{ number_format($ev->recettes, 0, ',', ' ') }} F</td>
                            <td>
                                @php $st = $ev->statutEffectif(); @endphp
                                @if($st === 'passé')
                                    <span class="sa-badge sa-badge-passed">Passé</span>
                                @elseif($st === 'publié')
                                    <span class="sa-badge sa-badge-success">Publié</span>
                                @elseif($st === 'brouillon')
                                    <span class="sa-badge sa-badge-secondary">Brouillon</span>
                                @else
                                    <span class="sa-badge sa-badge-danger">{{ ucfirst($st) }}</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Aucun événement</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="sa-card">
            <div class="sa-card-header">
                <span><i class="bi bi-pie-chart me-2" style="color: var(--sa-success);"></i>Répartition par événement</span>
            </div>
            <div class="sa-card-body p-3">
                @forelse($evenements as $ev)
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div>
                        <strong style="font-size:0.82rem;">{{ Str::limit($ev->titre, 30) }}</strong>
                        <div class="text-muted" style="font-size:0.72rem;">{{ $ev->tickets_vendus }} tickets</div>
                    </div>
                    <div class="fw-bold" style="color: var(--sa-success);">{{ number_format($ev->recettes, 0, ',', ' ') }} F</div>
                </div>
                @empty
                <p class="text-muted text-center py-3 mb-0">Aucune donnée</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="sa-card">
    <div class="sa-card-header">
        <span><i class="bi bi-clock-history me-2" style="color: var(--sa-primary);"></i>Derniers tickets vendus</span>
    </div>
    <div class="sa-card-body p-0">
        <table class="sa-table">
            <thead>
                <tr><th>Date</th><th>Événement</th><th>Acheteur</th><th>Email</th><th>WhatsApp</th><th>N° paiement</th><th>Montant</th><th>Méthode</th></tr>
            </thead>
            <tbody>
                @forelse($tickets as $ticket)
                <tr>
                    <td style="font-size:0.78rem;">{{ $ticket->date_achat->isoFormat('D MMM YYYY HH:mm') }}</td>
                    <td>{{ Str::limit($ticket->evenement->titre, 25) }}</td>
                    <td>{{ $ticket->nom_acheteur }}</td>
                    <td>{{ $ticket->email_acheteur }}</td>
                    <td>@if($ticket->whatsapp_acheteur){{ $ticket->whatsapp_acheteur }}@else <span class="text-muted">—</span> @endif</td>
                    <td>@if($ticket->telephone_paiement){{ $ticket->telephone_paiement }}@elseif($ticket->telephone_acheteur){{ $ticket->telephone_acheteur }}@else <span class="text-muted">—</span> @endif</td>
                    <td>
                        @if($ticket->montant > 0)
                        <span class="fw-bold" style="color: var(--sa-success);">{{ number_format($ticket->montant, 0, ',', ' ') }} F</span>
                        @else
                        <span class="text-muted">Gratuit</span>
                        @endif
                    </td>
                    <td>@if($ticket->montant > 0){{ \App\Models\Ticket::methodePaiementLabel($ticket->methode_paiement) }}@else — @endif</td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-3">Aucun ticket vendu</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($tickets->hasPages())
    <div class="p-3 d-flex justify-content-center">{{ $tickets->links() }}</div>
    @endif
</div>

<div class="sa-card">
    <div class="sa-card-header">
        <span><i class="bi bi-arrow-repeat me-2" style="color: var(--sa-primary);"></i>Historique des modifications</span>
        <span class="text-muted" style="font-size:0.8rem;">Taux et statuts</span>
    </div>
    <div class="sa-card-body p-0">
        @php
            $labelsEspeces = [null => 'Auto (règle 15 %)', 'toujours' => 'Toujours', 'jamais' => 'Jamais'];
            $labelsCommission = fn($v) => $v === null || $v === '' ? 'Défaut ('.rtrim(rtrim(number_format(\App\Models\Setting::commissionParDefaut(), 2, ',', ''), '0'), ',').' %'.')' : number_format((float) $v, 2, ',', '') . ' %';
            $champsControles = ['ventes_especes' => 'Ventes espèces', 'commission_pourcentage' => 'Commission'];
        @endphp
        <table class="sa-table">
            <thead>
                <tr><th>Date</th><th>Champ</th><th>Ancienne valeur</th><th>Nouvelle valeur</th><th>Superadmin</th></tr>
            </thead>
            <tbody>
                @forelse($historique as $log)
                    @php
                        $anciens = $log->details['ancien'] ?? [];
                        $nouveaux = $log->details['nouveau'] ?? [];
                        $aDesChangements = false;
                    @endphp
                    @foreach($champsControles as $champ => $libelle)
                        @php
                            $ancienne = $anciens[$champ] ?? null;
                            $nouvelle = $nouveaux[$champ] ?? null;
                        @endphp
                        @if($ancienne !== $nouvelle)
                            @php $aDesChangements = true; @endphp
                            <tr>
                                <td style="font-size:0.78rem;">{{ \Carbon\Carbon::parse($log->created_at)->isoFormat('D MMM YYYY HH:mm') }}</td>
                                <td>{{ $libelle }}</td>
                                <td>{{ $champ === 'ventes_especes' ? ($labelsEspeces[$ancienne] ?? '-') : $labelsCommission($ancienne) }}</td>
                                <td>{{ $champ === 'ventes_especes' ? ($labelsEspeces[$nouvelle] ?? '-') : $labelsCommission($nouvelle) }}</td>
                                <td>{{ $log->details['par'] ?? '-' }}</td>
                            </tr>
                        @endif
                    @endforeach
                    @if(!$aDesChangements)
                        <tr>
                            <td style="font-size:0.78rem;">{{ \Carbon\Carbon::parse($log->created_at)->isoFormat('D MMM YYYY HH:mm') }}</td>
                            <td>{{ $log->type_operation === 'evenement_annule' ? 'Annulation' : 'Contrôles' }}</td>
                            <td colspan="2" class="text-muted">{{ $log->type_operation === 'evenement_annule' ? 'Événement annulé' : 'Modification enregistrée' }}</td>
                            <td>{{ $log->details['par'] ?? '-' }}</td>
                        </tr>
                    @endif
                @empty
                <tr><td colspan="5" class="text-center text-muted py-3">Aucune modification enregistrée</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($historique->hasPages())
        <div class="p-3 d-flex justify-content-center">{{ $historique->links() }}</div>
        @endif
    </div>
</div>

{{-- Historique des messages et actions vers ce compte --}}
<div class="sa-card mb-4">
    <div class="sa-card-header">
        <span><i class="bi bi-clock-history me-2" style="color: var(--sa-primary);"></i>Rappels, messages et actions</span>
        <small class="text-muted">Tout ce qui a été envoyé ou décidé pour cet organisateur</small>
    </div>
    <div class="sa-card-body p-0">
        <table class="sa-table mb-0">
            <thead>
                <tr><th>Action</th><th>Par</th><th>Détail</th></tr>
            </thead>
            <tbody>
                @forelse($interventions as $log)
                    @php
                        $dateAction = \Carbon\Carbon::parse($log->created_at)->locale('fr')->format('d/m/Y');
                        $heureAction = \Carbon\Carbon::parse($log->created_at)->locale('fr')->format('H:i');
                        $detailsLog = $log->details ?? [];
                        $libellesActions = [
                            'organisateur_approuve' => ['Validé', 'success'],
                            'organisateur_rejete' => ['Rejeté', 'danger'],
                            'organisateur_suspendu' => ['Suspendu', 'danger'],
                            'organisateur_reactive' => ['Réactivé', 'info'],
                            'organisateur_corrections' => ['Corrections demandées', 'warning'],
                            'organisateur_supprime' => ['Supprimé', 'danger'],
                            'organisateur_restaure' => ['Restauré', 'success'],
                            'rappel_profil_incomplet' => ['Rappelé', 'info'],
                            'email_organisateur' => ['Email envoyé', 'info'],
                        ];
                        $action = $libellesActions[$log->type_operation] ?? [ucfirst(str_replace('_', ' ', $log->type_operation)), 'secondary'];
                        $acteur = ($detailsLog['source'] ?? null) === 'automatique'
                            ? 'Automatique'
                            : ($detailsLog['par_membre_nom'] ?? ($detailsLog['envoye_par'] ?? 'Propriétaire'));
                    @endphp
                    <tr>
                        <td style="font-size:0.8rem;">
                            <span class="sa-badge sa-badge-{{ $action[1] }}">{{ $action[0] }} le {{ $dateAction }} à {{ $heureAction }}</span>
                        </td>
                        <td style="font-size:0.78rem;">
                            {{ $acteur }}
                            @if(isset($detailsLog['par_membre_id']))
                                <span class="sa-badge sa-badge-secondary" style="font-size:0.62rem;">Équipe</span>
                            @endif
                        </td>
                        <td class="text-muted" style="font-size:0.75rem;">
                            {{ $detailsLog['sujet'] ?? ($detailsLog['motif'] ?? ($detailsLog['email'] ?? '-')) }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-3">Aucune action enregistrée</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<p class="text-muted text-center mt-3 mb-0" style="font-size:0.8rem;">
    <i class="bi bi-calendar-plus me-1"></i>Inscrit le {{ $user->created_at?->locale('fr')->isoFormat('D MMMM YYYY [à] HH:mm') ?? '—' }}
</p>

{{-- Modal Rejet --}}
<div id="rejetModal" class="modal-overlay" onclick="if(event.target===this)this.style.display='none'">
    <div class="modal-box">
        <div class="modal-header">
            <h5><i class="bi bi-x-circle me-2" style="color:var(--sa-danger);"></i>Rejeter {{ $user->nom }}</h5>
            <button class="modal-close" onclick="this.closest('.modal-overlay').style.display='none'">&times;</button>
        </div>
        <form action="{{ route('superadmin.organisateurs.rejeter', $user) }}" method="POST">
            @csrf
            <div class="modal-body">
                <p style="font-size:0.85rem;color:#666;margin-bottom:1rem;">Expliquez le motif du rejet. L'organisateur recevra un email avec cette explication.</p>
                <textarea name="motif" class="sa-form-control" rows="4" placeholder="Motif du rejet..." required style="resize:vertical;"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="sa-btn sa-btn-secondary" onclick="this.closest('.modal-overlay').style.display='none'">Annuler</button>
                <button type="submit" class="sa-btn sa-btn-danger"><i class="bi bi-x-lg"></i> Rejeter</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Corrections --}}
<div id="correctionsModal" class="modal-overlay" onclick="if(event.target===this)this.style.display='none'">
    <div class="modal-box">
        <div class="modal-header">
            <h5><i class="bi bi-pencil-square me-2" style="color:var(--sa-warning);"></i>Demander des corrections</h5>
            <button class="modal-close" onclick="this.closest('.modal-overlay').style.display='none'">&times;</button>
        </div>
        <form action="{{ route('superadmin.organisateurs.corrections', $user) }}" method="POST">
            @csrf
            <div class="modal-body">
                <p style="font-size:0.85rem;color:#666;margin-bottom:1rem;">Indiquez les modifications nécessaires. L'organisateur recevra un email et pourra corriger son profil.</p>
                <textarea name="motif" class="sa-form-control" rows="4" placeholder="Détail des corrections à apporter..." required style="resize:vertical;"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="sa-btn sa-btn-secondary" onclick="this.closest('.modal-overlay').style.display='none'">Annuler</button>
                <button type="submit" class="sa-btn sa-btn-warning"><i class="bi bi-send"></i> Envoyer</button>
            </div>
        </form>
    </div>
</div>

<style>
.modal-overlay {
    display: none;
    position: fixed; inset: 0;
    background: rgba(0,0,0,0.45);
    z-index: 9999;
    align-items: center;
    justify-content: center;
}
.modal-box {
    background: #fff;
    border-radius: 14px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0,0,0,0.2);
    animation: modalIn 0.2s ease;
}
@keyframes modalIn {
    from { transform: scale(0.95); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}
.modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 1.25rem;
    border-bottom: 1px solid #eee;
}
.modal-header h5 { margin: 0; font-size: 1rem; font-weight: 700; }
.modal-close {
    background: none; border: none;
    font-size: 1.5rem; cursor: pointer;
    color: #999; line-height: 1;
}
.modal-close:hover { color: #333; }
.modal-body { padding: 1.25rem; }
.modal-footer {
    padding: 0.75rem 1.25rem;
    border-top: 1px solid #eee;
    display: flex;
    justify-content: flex-end;
    gap: 0.5rem;
}
.sa-btn-warning {
    background: #e0a800; border: none; color: #fff; padding: 0.4rem 0.9rem;
    border-radius: 8px; font-size: 0.78rem; font-weight: 600; cursor: pointer;
    transition: opacity 0.15s;
}
.sa-btn-warning:hover { opacity: 0.85; }
.sa-btn-success {
    background: #2e7d4f; border: none; color: #fff; padding: 0.4rem 0.9rem;
    border-radius: 8px; font-size: 0.78rem; font-weight: 600; cursor: pointer;
    transition: opacity 0.15s;
}
.sa-btn-success:hover { opacity: 0.85; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('select[data-portee]').forEach(function (porteeSelect) {
        var evenementField = document.getElementById(porteeSelect.dataset.portee);
        if (!evenementField) return;
        var evenementSelect = evenementField.querySelector('select[name="evenement_id"]');
        if (!evenementSelect) return;

        function toggleEvenementField() {
            var isEvent = porteeSelect.value === 'evenement';
            evenementField.classList.toggle('d-none', !isEvent);
            evenementSelect.required = isEvent;
        }

        porteeSelect.addEventListener('change', toggleEvenementField);
        toggleEvenementField();
    });
});
</script>
@endsection