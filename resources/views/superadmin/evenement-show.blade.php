@extends('superadmin.layouts.master')

@section('title', $evenement->titre . ' — Événement')
@section('page-title', Str::limit($evenement->titre, 40))

@push('styles')
<style>
    .sa-detail-champ-label {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        margin-bottom: 0.35rem;
        font-size: 0.78rem;
        font-weight: 700;
        color: #211c31;
    }
    .sa-detail-champ-label i { color: var(--sa-primary); font-size: 0.85rem; }
    .sa-detail-aide {
        display: block;
        margin-top: 0.3rem;
        font-size: 0.7rem;
        color: var(--sa-text-muted);
    }
    .sa-detail-suffixe {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 0.8rem;
        color: var(--sa-text-muted);
        pointer-events: none;
    }
    .sa-detail-liste form { margin: 0; }
    .sa-detail-groupe {
        padding: 0.5rem 1rem 0.3rem;
        background: #faf9fb;
        border-bottom: 1px solid var(--sa-border);
        font-size: 0.66rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--sa-text-muted);
    }
    .sa-detail-groupe.est-danger {
        background: rgba(231, 76, 60, 0.04);
        color: var(--sa-danger);
    }
    .sa-detail-ligne {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        width: 100%;
        padding: 0.68rem 1rem;
        border: 0;
        border-bottom: 1px solid var(--sa-border);
        background: transparent;
        color: #211c31;
        font-size: 0.83rem;
        font-weight: 600;
        text-align: left;
        text-decoration: none;
        cursor: pointer;
        transition: background 0.15s;
    }
    .sa-detail-ligne:hover { background: #faf8fc; color: #211c31; }
    .sa-detail-ligne > i {
        width: 1.15rem;
        flex-shrink: 0;
        text-align: center;
        color: var(--sa-primary);
    }
    .sa-detail-ligne small {
        display: block;
        font-size: 0.7rem;
        font-weight: 400;
        color: var(--sa-text-muted);
    }
    .sa-detail-ligne.est-success, .sa-detail-ligne.est-success > i { color: var(--sa-success); }
    .sa-detail-ligne.est-warning > i { color: #d68910; }
    .sa-detail-ligne.est-danger, .sa-detail-ligne.est-danger > i { color: var(--sa-danger); }
    .sa-detail-ligne.est-danger:hover { background: rgba(231, 76, 60, 0.06); }
</style>
@endpush

@section('content')
<div class="mb-3 d-flex justify-content-between align-items-center">
    <a href="{{ route('superadmin.evenements') }}" class="text-decoration-none small" style="color: var(--sa-primary);">
        <i class="bi bi-arrow-left"></i> Tous les événements
    </a>
    <a href="{{ route('superadmin.organisateurs.voir', $evenement->user) }}" class="text-decoration-none small" style="color: var(--sa-primary);">
        <i class="bi bi-person"></i> {{ $evenement->user->nom ?? 'Organisateur' }}
    </a>
</div>

@php
    $statutEffectif = $evenement->statutEffectif();
    $badgeMap = ['publié' => 'success', 'brouillon' => 'secondary', 'annulé' => 'danger', 'passé' => 'passed'];
    $labelMap = ['publié' => 'Publié', 'brouillon' => 'Brouillon', 'annulé' => 'Annulé', 'passé' => 'Passé'];
    $statutEspeces = $evenement->ventes_especes ?? $evenement->user?->ventes_especes;
    $labelEspecesEffectif = $statutEspeces === 'toujours' ? 'Toujours autorisées' : ($statutEspeces === 'jamais' ? 'Jamais (bloquées)' : 'Auto (règle 15 %)');
    $labelCommissionEffectif = $commissionPct;
    $limiteAgents = $evenement->limiteAgentsVente();
    $labelAgentsEffectif = $limiteAgents === null ? 'illimité' : ($limiteAgents . ' agents');
    $limiteScan = $evenement->limiteAgentsScan();
    $labelScanEffectif = $limiteScan === null ? 'illimité' : ($limiteScan . ' agents');
@endphp

<div class="row g-2 mb-3">
    <div class="col-6 col-md-3">
        <div class="sa-card text-center py-3 h-100">
            <div class="fw-bold fs-5" style="color: var(--sa-primary);">{{ $evenement->quota_vendu }} / {{ $evenement->capacite }}</div>
            <small class="text-muted">Places en ligne vendues</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="sa-card text-center py-3 h-100">
            <div class="fw-bold fs-5" style="color: #3498db;">{{ $bilan['ventes_nb'] }}</div>
            <small class="text-muted">Billets vendus (en ligne + espèces)</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="sa-card text-center py-3 h-100">
            <div class="fw-bold fs-5" style="color: #7B3FA0;">{{ number_format($bilan['physique_nb'], 0, ',', ' ') }}</div>
            <small class="text-muted">Billets physiques</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="sa-card text-center py-3 h-100">
            <div class="fw-bold fs-5" style="color: var(--sa-primary);">{{ $ticketsScannes }}</div>
            <small class="text-muted">Tickets scannés</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="sa-card text-center py-3 h-100">
            <div class="fw-bold fs-5" style="color: #3498db;">{{ number_format($bilan['mobile'], 0, ',', ' ') }} F</div>
            <small class="text-muted">Encaissé en ligne (Mobile Money)</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="sa-card text-center py-3 h-100">
            <div class="fw-bold fs-5" style="color: var(--sa-danger);">{{ number_format($bilan['commission_ventes'] + $bilan['commission_physique'], 0, ',', ' ') }} F</div>
            <small class="text-muted">Commission totale PaxEvent</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="sa-card text-center py-3 h-100">
            <div class="fw-bold fs-5" style="color: var(--sa-success);">{{ $agentsScan }}</div>
            <small class="text-muted">Agents scan liés</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="sa-card text-center py-3 h-100">
            <div class="fw-bold fs-5" style="color: #3498db;">{{ $agentsVente }}</div>
            <small class="text-muted">Agents vente liés</small>
        </div>
    </div>
</div>

@include('superadmin.partials.bilan-financier', ['bilan' => $bilan])

<div class="row g-2 mb-4">
    <div class="col-6 col-md-3">
        <div class="sa-card text-center py-2">
            <div class="fw-bold" style="color: var(--sa-primary);">{{ $affiliationStats['affilies'] ?? 0 }}</div>
            <small class="text-muted">Affiliés liés</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="sa-card text-center py-2">
            <div class="fw-bold">{{ $affiliationStats['liens_actifs'] ?? 0 }} / {{ $affiliationStats['liens'] ?? 0 }}</div>
            <small class="text-muted">Liens d'affiliation actifs</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="sa-card text-center py-2">
            <div class="fw-bold" style="color:#3498db;">{{ $affiliationStats['ventes'] ?? 0 }}</div>
            <small class="text-muted">Ventes via affiliation</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="sa-card text-center py-2">
            <div class="fw-bold" style="color: var(--sa-danger);">{{ number_format($affiliationStats['commissions'] ?? 0, 0, ',', ' ') }} F</div>
            <small class="text-muted">Commissions affiliés</small>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-7">
        <div class="sa-card h-100">
            <div class="sa-card-header">
                <span class="d-flex align-items-center gap-2">
                    <i class="bi bi-sliders" style="color: var(--sa-primary);"></i>
                    Contrôles de l’événement
                </span>
                <span class="text-muted" style="font-size:0.76rem;">Spécifique › organisateur › défaut</span>
            </div>
            <div class="sa-card-body">
                <form action="{{ route('superadmin.evenements.controles', $evenement) }}" method="POST">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="sa-detail-champ-label" for="ventes_especes">
                                <i class="bi bi-cash-coin" aria-hidden="true"></i> Ventes espèces
                            </label>
                            <select id="ventes_especes" name="ventes_especes" class="sa-form-control">
                                <option value="">Héritage ({{ $labelEspecesEffectif }})</option>
                                <option value="toujours" @selected($evenement->ventes_especes === 'toujours')>Toujours autorisées</option>
                                <option value="jamais" @selected($evenement->ventes_especes === 'jamais')>Jamais (bloquées)</option>
                            </select>
                            <small class="sa-detail-aide">Effectif : {{ $labelEspecesEffectif }}</small>
                        </div>
                        <div class="col-md-6">
                            <label class="sa-detail-champ-label" for="commission_pourcentage">
                                <i class="bi bi-percent" aria-hidden="true"></i> Commission
                            </label>
                            <div class="position-relative">
                                <input type="number" id="commission_pourcentage" name="commission_pourcentage" class="sa-form-control"
                                       min="0" max="5" step="0.5" value="{{ $evenement->commission_pourcentage }}"
                                       placeholder="Héritage ({{ $labelCommissionEffectif }} %)" style="padding-right:2.2rem;">
                                <span class="sa-detail-suffixe">%</span>
                            </div>
                            @if($evenement->commissionNouvelleRegle())
                                @php $pctFrais = fn ($n) => rtrim(rtrim(number_format($n, 2, ',', ''), '0'), ','); @endphp
                                <small class="sa-detail-aide">Sans effet ici : {{ $pctFrais(\App\Services\CommissionAcheteur::taux()) }} % fixes (organisateur {{ $pctFrais(\App\Services\CommissionAcheteur::partOrganisateur($evenement)) }} %, acheteur {{ $pctFrais(\App\Services\CommissionAcheteur::partAcheteur($evenement)) }} %)</small>
                            @else
                                <small class="sa-detail-aide">Effectif : {{ $labelCommissionEffectif }} %</small>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <label class="sa-detail-champ-label" for="max_agents_vente">
                                <i class="bi bi-people" aria-hidden="true"></i> Agents de vente (max)
                            </label>
                            <select id="max_agents_vente" name="max_agents_vente" class="sa-form-control">
                                <option value="">Défaut (2 agents)</option>
                                <option value="5" @selected($evenement->max_agents_vente === 5)>5 agents</option>
                                <option value="10" @selected($evenement->max_agents_vente === 10)>10 agents</option>
                                <option value="0" @selected($evenement->max_agents_vente === 0)>Illimité</option>
                            </select>
                            <small class="sa-detail-aide">Effectif : {{ $labelAgentsEffectif }} · Créés : {{ $agentsVente }}</small>
                        </div>
                        <div class="col-md-6">
                            <label class="sa-detail-champ-label" for="max_agents_scan">
                                <i class="bi bi-qr-code-scan" aria-hidden="true"></i> Agents de scan (max)
                            </label>
                            <select id="max_agents_scan" name="max_agents_scan" class="sa-form-control">
                                <option value="">Défaut (2 agents)</option>
                                <option value="5" @selected($evenement->max_agents_scan === 5)>5 agents</option>
                                <option value="10" @selected($evenement->max_agents_scan === 10)>10 agents</option>
                                <option value="0" @selected($evenement->max_agents_scan === 0)>Illimité</option>
                            </select>
                            <small class="sa-detail-aide">Effectif : {{ $labelScanEffectif }} · Créés : {{ $agentsScan }}</small>
                        </div>
                        <div class="col-12 d-flex justify-content-end">
                            <button type="submit" class="sa-btn sa-btn-primary justify-content-center">
                                <i class="bi bi-check-lg" aria-hidden="true"></i> Enregistrer les contrôles
                            </button>
                        </div>
                    </div>
                </form>
                <div class="mt-3 pt-3" style="border-top:1px solid var(--sa-border);font-size:0.76rem;color:var(--sa-text-muted);">
                    <i class="bi bi-info-circle me-1" style="color:var(--sa-primary);" aria-hidden="true"></i>
                    Une valeur « Héritage / Défaut » suit la règle de l’organisateur, sinon le défaut PaxEvent.
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="sa-card h-100">
            <div class="sa-card-header">
                <span class="d-flex align-items-center gap-2">
                    <i class="bi bi-shield-exclamation" style="color:var(--sa-danger);" aria-hidden="true"></i>
                    Actions
                </span>
            </div>
            <div class="sa-card-body p-0">
                @php
                    $nlObjet = '🎉 '.$evenement->titre.' — réservez vos billets !';
                    $nlMessage = '🎉 '.$evenement->titre." arrive bientôt !\n\n"
                        .($evenement->date_event ? '📅 '.$evenement->date_event->isoFormat('D MMM YYYY HH:mm')."\n" : '')
                        .($evenement->lieu ? '📍 '.$evenement->lieu."\n" : '')
                        ."\nRéservez vos billets dès maintenant sur PaxEvent :\n"
                        .route('evenements.public.show', $evenement)."\n\nÉquipe PaxEvent";
                @endphp
                <div class="sa-detail-liste">
                    <div class="sa-detail-groupe">Gestion de l’événement</div>

                    @if($evenement->statut !== 'publié')
                        <form action="{{ route('superadmin.evenements.mettre-en-avant', $evenement) }}" method="POST">
                            @csrf
                            <button type="submit" class="sa-detail-ligne est-success">
                                <i class="bi bi-check-lg" aria-hidden="true"></i>
                                <span>Publier<small>Rendre l’événement visible du public</small></span>
                            </button>
                        </form>
                    @else
                        <form action="{{ route('superadmin.evenements.a-la-une', $evenement) }}" method="POST">
                            @csrf
                            <button type="submit" class="sa-detail-ligne est-warning">
                                <i class="bi bi-{{ $evenement->a_la_une ? 'star-fill' : 'star' }}" aria-hidden="true"></i>
                                <span>
                                    {{ $evenement->a_la_une ? 'Retirer de la une' : 'Mettre à la une' }}
                                    <small>{{ $evenement->a_la_une ? 'Ne plus afficher sur la page d’accueil' : 'Afficher sur la page d’accueil' }}</small>
                                </span>
                            </button>
                        </form>
                        @if($evenement->a_la_une)
                            <div class="sa-detail-ligne">
                                <i class="bi bi-arrow-down-up" aria-hidden="true"></i>
                                <span class="flex-grow-1">Ordre d’affichage<small>Position dans la une</small></span>
                                <form action="{{ route('superadmin.evenements.a-la-une.ordre', [$evenement, 'haut']) }}" method="POST" class="me-1">
                                    @csrf
                                    <button type="submit" class="sa-btn sa-btn-sm sa-btn-outline" title="Monter dans la une"><i class="bi bi-arrow-up"></i></button>
                                </form>
                                <form action="{{ route('superadmin.evenements.a-la-une.ordre', [$evenement, 'bas']) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="sa-btn sa-btn-sm sa-btn-outline" title="Descendre dans la une"><i class="bi bi-arrow-down"></i></button>
                                </form>
                            </div>
                        @endif
                    @endif

                    <form action="{{ route('superadmin.evenements.masquer', $evenement) }}" method="POST">
                        @csrf
                        <button type="submit" class="sa-detail-ligne">
                            <i class="bi bi-eye-slash" aria-hidden="true"></i>
                            <span>Masquer<small>Passer en brouillon, invisible du public</small></span>
                        </button>
                    </form>

                    <button type="button" class="sa-detail-ligne" data-prefill-id="single" onclick="ouvrirNewsletter(this)" title="Préparer une newsletter">
                        <i class="bi bi-send" aria-hidden="true"></i>
                        <span>Newsletter<small>Préparer un email pour les abonnés</small></span>
                    </button>

                    <a href="{{ route('superadmin.campagnes-marketing') }}" class="sa-detail-ligne" title="Voir les demandes de campagne">
                        <i class="bi bi-megaphone" aria-hidden="true"></i>
                        <span>Campagnes<small>Consulter les demandes de campagne</small></span>
                    </a>

                    <div class="sa-detail-groupe est-danger">Actions sensibles</div>

                    <form action="{{ route('superadmin.evenements.suspendre', $evenement) }}" method="POST"
                          onsubmit='return confirm(@js("Suspendre « ".$evenement->titre." » ?"))'>
                        @csrf
                        <button type="submit" class="sa-detail-ligne est-danger">
                            <i class="bi bi-pause-fill" aria-hidden="true"></i>
                            <span>Suspendre<small>Annuler l’événement et bloquer la billetterie</small></span>
                        </button>
                    </form>

                    <form action="{{ route('superadmin.evenements.supprimer', $evenement) }}" method="POST"
                          onsubmit='return confirm(@js("Supprimer définitivement « ".$evenement->titre." » ? Cette action est irréversible."))'>
                        @csrf @method('DELETE')
                        <button type="submit" class="sa-detail-ligne est-danger">
                            <i class="bi bi-trash-fill" aria-hidden="true"></i>
                            <span>Supprimer<small>Effacer définitivement l’événement et ses données</small></span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="sa-card h-100">
            <div class="sa-card-header">
                <span><i class="bi bi-ticket-perforated me-2" style="color: var(--sa-success);"></i>Tarifs</span>
            </div>
            <div class="sa-card-body p-0">
                <table class="sa-table">
                    <thead><tr><th>Nom</th><th>Prix</th><th>Vendus</th><th>Statut</th></tr></thead>
                    <tbody>
                        @forelse($evenement->tarifs as $tarif)
                        <tr>
                            <td>{{ $tarif->nom }}</td>
                            <td>{{ number_format($tarif->prix, 0, ',', ' ') }} F</td>
                            <td>{{ $tarif->quantite_vendue ?? 0 }}</td>
                            <td>{{ $tarif->statut === 'actif' ? 'Actif' : ucfirst($tarif->statut) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Aucun tarif</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="sa-card h-100">
            <div class="sa-card-header">
                <span><i class="bi bi-calendar-event me-2" style="color: var(--sa-primary);"></i>Informations</span>
            </div>
            <div class="sa-card-body">
                <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #f0f0f0;">
                    <span class="text-muted small">Statut</span>
                    <span class="sa-badge sa-badge-{{ $badgeMap[$statutEffectif] ?? 'warning' }}">{{ $labelMap[$statutEffectif] ?? $statutEffectif }}</span>
                </div>
                <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #f0f0f0;">
                    <span class="text-muted small">Date</span>
                    <span class="fw-semibold small">{{ $evenement->date_event->isoFormat('D MMM YYYY HH:mm') }}</span>
                </div>
                <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #f0f0f0;">
                    <span class="text-muted small">Lieu</span>
                    <span class="fw-semibold small">{{ $evenement->lieu }}</span>
                </div>
                <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #f0f0f0;">
                    <span class="text-muted small">Catégorie</span>
                    <span class="fw-semibold small">{{ ucfirst($evenement->categorie ?? '-') }}</span>
                </div>
                <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #f0f0f0;">
                    <span class="text-muted small">Gratuit</span>
                    <span class="fw-semibold small">{{ $evenement->gratuit ? 'Oui' : 'Non' }}</span>
                </div>
                <div class="d-flex justify-content-between py-2">
                    <span class="text-muted small">Organisateur</span>
                    <a href="{{ route('superadmin.organisateurs.voir', $evenement->user) }}" class="fw-semibold small text-decoration-none" style="color: var(--sa-primary);">{{ $evenement->user->nom ?? '-' }}</a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="sa-card h-100">
            <div class="sa-card-header">
                <span><i class="bi bi-bar-chart me-2" style="color: var(--sa-primary);"></i>Statistiques de vente (par tarif)</span>
            </div>
            <div class="sa-card-body p-0">
                <table class="sa-table">
                    <thead><tr><th>Tarif</th><th>Ventes</th><th>Montant</th></tr></thead>
                    <tbody>
                        @forelse($ventesParTarif ?? [] as $ligne)
                            @php $tarifNom = ($tarifsMap[$ligne->tarif_id]->nom ?? null) ?? ($ligne->tarif->nom ?? 'Tarif supprimé / inconnu'); @endphp
                            <tr>
                                <td>{{ $tarifNom }}</td>
                                <td>{{ $ligne->nb }}</td>
                                <td class="fw-semibold">{{ number_format($ligne->total ?? 0, 0, ',', ' ') }} F</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Aucune vente payée</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="sa-card h-100">
            <div class="sa-card-header">
                <span><i class="bi bi-people me-2" style="color: var(--sa-success);"></i>Agents liés</span>
            </div>
            <div class="sa-card-body">
                <div class="mb-3">
                    <div class="fw-semibold small mb-1"><i class="bi bi-qr-code-scan me-1"></i>Agents de scan ({{ $agentsScan ?? 0 }})</div>
                    @forelse($agentsScanList ?? [] as $agent)
                        <div class="d-flex justify-content-between align-items-center py-1" style="border-bottom:1px solid #f5f5f5;font-size:0.82rem;">
                            <span>{{ $agent->prenom ?? '' }} {{ $agent->nom ?? '' }}</span>
                            <span class="text-muted">{{ $agent->email ?? $agent->telephone ?? '' }}</span>
                        </div>
                    @empty
                        <div class="text-muted small">Aucun agent de scan lié.</div>
                    @endforelse
                </div>
                <div>
                    <div class="fw-semibold small mb-1"><i class="bi bi-cash-coin me-1"></i>Agents de vente ({{ $agentsVente ?? 0 }})</div>
                    @forelse($agentsVenteList ?? [] as $agent)
                        <div class="d-flex justify-content-between align-items-center py-1" style="border-bottom:1px solid #f5f5f5;font-size:0.82rem;">
                            <span>{{ $agent->prenom ?? '' }} {{ $agent->nom ?? '' }}</span>
                            <span class="text-muted">{{ $agent->email ?? $agent->telephone ?? '' }}</span>
                        </div>
                    @empty
                        <div class="text-muted small">Aucun agent de vente lié.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<div class="sa-card mb-4">
    <div class="sa-card-header">
        <span><i class="bi bi-share me-2" style="color:#8b5cf6;"></i>Affiliés & co-parrainage</span>
        <span class="text-muted" style="font-size:0.8rem;">
            {{ ($affiliationStats['actif'] ?? false) ? 'Activé' : 'Non activé' }}
            @if(($affiliationStats['pourcentage'] ?? null) !== null) · {{ $affiliationStats['pourcentage'] }}% @endif
        </span>
    </div>
    <div class="sa-card-body">
        <div class="row g-2 mb-3">
            <div class="col-6 col-md-3"><div class="small text-muted">Affiliés liés</div><div class="fw-bold">{{ $affiliationStats['affilies'] ?? 0 }}</div></div>
            <div class="col-6 col-md-3"><div class="small text-muted">Liens (actifs / total)</div><div class="fw-bold">{{ $affiliationStats['liens_actifs'] ?? 0 }} / {{ $affiliationStats['liens'] ?? 0 }}</div></div>
            <div class="col-6 col-md-3"><div class="small text-muted">Clics</div><div class="fw-bold">{{ number_format($affiliationStats['clics'] ?? 0, 0, ',', ' ') }}</div></div>
            <div class="col-6 col-md-3"><div class="small text-muted">Ventes affiliées</div><div class="fw-bold">{{ $affiliationStats['ventes'] ?? 0 }}</div></div>
            <div class="col-6 col-md-3"><div class="small text-muted">Commissions totales</div><div class="fw-bold" style="color:var(--sa-danger);">{{ number_format($affiliationStats['commissions'] ?? 0, 0, ',', ' ') }} F</div></div>
            <div class="col-6 col-md-3"><div class="small text-muted">Commissions en attente</div><div class="fw-bold">{{ number_format($affiliationStats['en_attente'] ?? 0, 0, ',', ' ') }} F</div></div>
        </div>

        <div class="fw-semibold small mb-2">Liens d'affiliation</div>
        <div class="table-responsive mb-3">
            <table class="sa-table">
                <thead><tr><th>Affilié</th><th>Code</th><th>%</th><th>Clics</th><th>Ventes</th><th>Commissions</th><th>Statut</th></tr></thead>
                <tbody>
                    @forelse($liensAffiliation ?? [] as $lien)
                        @php $statsLien = ($ventesParLien[$lien->id] ?? null); @endphp
                        <tr>
                            <td>{{ $lien->affiliate->nom_complet ?? trim(($lien->affiliate->prenom ?? '').' '.($lien->affiliate->nom ?? '')) ?: ('#'.($lien->affiliate_id ?? '?')) }}</td>
                            <td><code>{{ $lien->code }}</code></td>
                            <td>{{ $lien->pourcentage }}%</td>
                            <td>{{ $lien->clics ?? 0 }}</td>
                            <td>{{ $statsLien->ventes ?? 0 }}</td>
                            <td>{{ number_format($statsLien->commissions ?? 0, 0, ',', ' ') }} F</td>
                            <td>{!! ($lien->actif ?? false) ? '<span class="sa-badge sa-badge-success">Actif</span>' : '<span class="sa-badge sa-badge-secondary">Inactif</span>' !!}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-3">Aucun affilié lié à cet événement.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="fw-semibold small mb-2">Dernières commissions d'affiliation</div>
        <div class="table-responsive">
            <table class="sa-table">
                <thead><tr><th>Date</th><th>Affilié</th><th>Type</th><th>Montant</th><th>Statut</th></tr></thead>
                <tbody>
                    @forelse($dernieresCommissionsAffiliation ?? [] as $com)
                        <tr>
                            <td style="font-size:0.78rem;">{{ $com->created_at ? $com->created_at->format('d/m/Y H:i') : '-' }}</td>
                            <td>{{ $com->affiliate->nom_complet ?? trim(($com->affiliate->prenom ?? '').' '.($com->affiliate->nom ?? '')) ?: '-' }}</td>
                            <td>{{ $com->type === \App\Models\AffiliateCommission::TYPE_CO_PARRAINAGE ? 'Co-parrainage' : 'Parrainage' }}</td>
                            <td class="fw-semibold">{{ number_format($com->montant ?? 0, 0, ',', ' ') }} F</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $com->statut ?? '-')) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Aucune commission d'affiliation.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="sa-card mb-4">
    <div class="sa-card-header">
        <span><i class="bi bi-ticket me-2" style="color: var(--sa-success);"></i>Derniers billets vendus</span>
    </div>
    <div class="sa-card-body p-0">
        <table class="sa-table">
            <thead>
                <tr><th>Date</th><th>Acheteur</th><th>Email</th><th>WhatsApp</th><th>N° paiement</th><th>Tarif</th><th>Montant</th><th>Paiement</th></tr>
            </thead>
            <tbody>
                @forelse($tickets as $ticket)
                <tr>
                    <td style="font-size:0.78rem;">{{ $ticket->date_achat->isoFormat('D MMM YYYY HH:mm') }}</td>
                    <td>{{ $ticket->nom_acheteur }}</td>
                    <td>{{ $ticket->email_acheteur }}</td>
                    <td>@if($ticket->whatsapp_acheteur){{ $ticket->whatsapp_acheteur }}@else <span class="text-muted">—</span> @endif</td>
                    <td>@if($ticket->telephone_paiement){{ $ticket->telephone_paiement }}@elseif($ticket->telephone_acheteur){{ $ticket->telephone_acheteur }}@else <span class="text-muted">—</span> @endif</td>
                    <td>{{ $ticket->nom_tarif }}</td>
                    @php $estPaye = $ticket->statut_paiement === 'payé'; @endphp
                    <td>
                        @if($ticket->montant <= 0)
                        <span class="text-muted">Gratuit</span>
                        @elseif($estPaye)
                        <span class="fw-bold" style="color: var(--sa-success);">{{ number_format($ticket->montant, 0, ',', ' ') }} F</span>
                        @else
                        <span class="text-muted" style="text-decoration: line-through;">{{ number_format($ticket->montant, 0, ',', ' ') }} F</span>
                        @endif
                    </td>
                    <td>
                        @switch($ticket->statut_paiement)
                            @case('payé')
                                @if($ticket->montant > 0){{ \App\Models\Ticket::methodePaiementLabel($ticket->methode_paiement) }}@else — @endif
                                @break
                            @case('échoué')
                                <span class="sa-badge sa-badge-danger">Paiement échoué</span>
                                @break
                            @case('en_attente')
                                <span class="sa-badge sa-badge-warning">Non payé (en attente)</span>
                                @break
                            @case('remboursé')
                                <span class="sa-badge" style="background:#eee;color:#555;">Remboursé</span>
                                @break
                            @default
                                <span class="sa-badge sa-badge-danger">Non payé</span>
                        @endswitch
                        @if($ticket->annule)<span class="sa-badge" style="background:#eee;color:#555;">Annulé</span>@endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-3">Aucun billet vendu</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="sa-card mb-4">
    <div class="sa-card-header">
        <span><i class="bi bi-tools me-2" style="color:#e74c3c;"></i>Support technique</span>
        <a href="{{ route('superadmin.support', ['evenement_id' => $evenement->id]) }}" class="sa-btn sa-btn-sm" style="background:var(--sa-primary);border:none;color:#fff;text-decoration:none;">
            <i class="bi bi-search"></i> Réconcilier
        </a>
    </div>
    <div class="sa-card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="d-flex align-items-center gap-2" style="font-size:0.85rem;">
                    <span class="sa-badge sa-badge-warning">{{ $ticketsEnAttente }}</span>
                    <span>Tickets en attente de paiement</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="d-flex align-items-center gap-2" style="font-size:0.85rem;">
                    @if($incidentsSupport > 0)
                        <span class="sa-badge sa-badge-danger">{{ $incidentsSupport }}</span>
                        <span>Incidents paiement FedaPay à traiter</span>
                    @else
                        <span class="sa-badge sa-badge-success">0</span>
                        <span>Aucun incident FedaPay en attente</span>
                    @endif
                </div>
            </div>
        </div>
        @if($incidentsSupport > 0)
            <div class="mt-3" style="font-size:0.78rem;color:#e74c3c;background:rgba(231,76,60,0.06);padding:0.6rem 0.8rem;border-radius:8px;">
                <i class="bi bi-exclamation-triangle me-1"></i>
                Des clients ont probablement été débités sans recevoir leur billet. Ouvrez le support technique pour vérifier et confirmer les tickets via FedaPay.
            </div>
        @endif
    </div>
</div>

<div class="sa-card">
    <div class="sa-card-header">
        <span><i class="bi bi-arrow-repeat me-2" style="color: var(--sa-primary);"></i>Historique des modifications</span>
    </div>
    <div class="sa-card-body p-0">
        @php
            $formatControle = function ($champ, $valeur) {
                if ($champ === 'ventes_especes') {
                    return $valeur === 'toujours' ? 'Toujours' : ($valeur === 'jamais' ? 'Jamais' : 'Héritage');
                }
                if ($champ === 'commission_pourcentage') {
                    return $valeur === null || $valeur === '' ? 'Défaut ('.rtrim(rtrim(number_format(\App\Models\Setting::commissionParDefaut(), 2, ',', ''), '0'), ',').' %'.')' : number_format((float) $valeur, 2, ',', '') . ' %';
                }
                if ($champ === 'max_agents_vente') {
                    if ($valeur === null || $valeur === '') return 'Défaut (2 agents)';
                    if ((int) $valeur === 0) return 'Illimité';
                    return (int) $valeur . ' agents';
                }
                return '-';
            };
            $champsControles = ['ventes_especes' => 'Ventes espèces', 'commission_pourcentage' => 'Commission', 'max_agents_vente' => 'Agents de vente'];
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
                                <td>{{ $formatControle($champ, $ancienne) }}</td>
                                <td>{{ $formatControle($champ, $nouvelle) }}</td>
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

@include('superadmin.partials.newsletter-modal')

@push('scripts')
<script>
const NEWSLETTER_PREFILL = { single: @json(['objet' => $nlObjet, 'message' => $nlMessage]) };
</script>
@endpush
@endsection
