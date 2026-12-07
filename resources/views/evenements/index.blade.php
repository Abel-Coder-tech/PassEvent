@extends('layouts.app')

@section('title', 'Événements')

@section('page-title', 'Mes événements')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Tableau de bord</a></li>
    <li class="breadcrumb-item active" aria-current="page">Événements</li>
@endsection

@section('content')
<div class="page-content">
    @if($evenementBloque = session('evenement_suppression_bloquee'))
        <div class="alert alert-warning" role="alert">
            Cet événement ne peut pas être annulé car des billets payants ont déjà été vendus. Pour demander une assistance,
            <button type="button" class="alert-link btn btn-link p-0 align-baseline" onclick='contacterAssistanceAnnulation(@js($evenementBloque["id"]), @js($evenementBloque["titre"]))'>contactez l’équipe PaxEvent</button>.
        </div>
    @endif

    <!-- Subtitle -->
    <p class="text-muted mb-4" style="font-size: 0.9rem; margin-top: -0.5rem;">
        {{ $totalEvenements }} événement{{ $totalEvenements > 1 ? 's' : '' }} · {{ number_format($totalBilletsVendus, 0, ',', ' ') }} billet{{ $totalBilletsVendus > 1 ? 's' : '' }} vendu{{ $totalBilletsVendus > 1 ? 's' : '' }}
        <span class="d-inline-flex align-items-center gap-2 ms-0 ms-sm-3 mt-1 mt-sm-0" style="vertical-align: middle; white-space: nowrap;">
            <button type="button" class="btn btn-sm" style="background:var(--violet-clair);color:#fff;border-radius:8px;font-weight:600;font-size:0.72rem;padding:0.25rem 0.55rem;" onclick="openDemande('evenement_a_la_une')">
                <i class="bi bi-star me-1"></i><span class="d-none d-sm-inline">Mettre un événement à la une</span><span class="d-sm-none">À la une</span>
            </button>
            <button type="button" class="btn btn-sm" style="background:var(--violet);color:#fff;border-radius:8px;font-weight:600;font-size:0.72rem;padding:0.25rem 0.55rem;" onclick="openDemande('booster_promouvoir')">
                <i class="bi bi-megaphone me-1"></i><span class="d-none d-sm-inline">Booster / promouvoir</span><span class="d-sm-none">Booster</span>
            </button>
        </span>
    </p>

    <!-- Stat Cards -->
    <div class="row g-2 mt-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="metric-card" style="border-top-color: var(--violet);">
                <div class="metric-label">Total événements</div>
                <div class="metric-value">{{ $totalEvenements }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="metric-card" style="border-top-color: var(--vert);">
                <div class="metric-label">En cours</div>
                <div class="metric-value" style="color: var(--vert);">{{ $enCours }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="metric-card" style="border-top-color: var(--teal);">
                <div class="metric-label">À venir</div>
                <div class="metric-value" style="color: var(--teal);">{{ $aVenir }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="metric-card" style="border-top-color: var(--gris);">
                <div class="metric-label">Terminés</div>
                <div class="metric-value" style="color: var(--gris);">{{ $termines }}</div>
            </div>
        </div>
    </div>

    <!-- Toolbar: Search + Filters + Create -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-4">
        <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center gap-2 w-100">
            <div class="position-relative w-100" style="max-width: 320px;">
                <i class="bi bi-search position-absolute" style="left: 12px; top: 50%; transform: translateY(-50%); color: var(--gris); font-size: 0.9rem;"></i>
                <input type="text" class="form-control ps-5 py-2 border rounded-3" id="searchInput" placeholder="Rechercher un événement…" style="border-color: var(--ligne); font-size: 0.88rem;">
            </div>
            <div class="d-flex gap-2 flex-wrap" id="filterBtns">
                <button class="btn btn-sm filter-btn active" data-filter="all" style="border-radius: 20px; font-size: 0.82rem; padding: 0.35rem 1rem; border: 1px solid var(--vert); background: var(--vert); color: #fff;">Tous</button>
                <button class="btn btn-sm filter-btn" data-filter="en-cours" style="border-radius: 20px; font-size: 0.82rem; padding: 0.35rem 1rem; border: 1px solid var(--ligne); color: var(--sombre); background: var(--blanc);">En cours</button>
                <button class="btn btn-sm filter-btn" data-filter="a-venir" style="border-radius: 20px; font-size: 0.82rem; padding: 0.35rem 1rem; border: 1px solid var(--ligne); color: var(--sombre); background: var(--blanc);">À venir</button>
                <button class="btn btn-sm filter-btn" data-filter="termines" style="border-radius: 20px; font-size: 0.82rem; padding: 0.35rem 1rem; border: 1px solid var(--ligne); color: var(--sombre); background: var(--blanc);">Terminés</button>
            </div>
        </div>
    </div>

    <!-- Event Cards List -->
    <div class="d-flex flex-column gap-3" id="eventsList">
        @forelse($evenements as $evenement)
            @php
                $now = now();
                $isPast = $evenement->evenementPasse(); // 12 h après le début de la dernière session
                $isToday = ! $isPast && ($evenement->date_event->isToday() || $evenement->date_event <= $now); // en cours
                $suppressionBloquee = $evenement->suppressionOrganisateurBloquee();

                // La capacité ne s'applique qu'aux billets en ligne.
                $enLigne = (int) ($evenement->billets_en_ligne ?? 0);
                $physiques = (int) ($evenement->billets_physiques ?? 0);
                $capacite = $evenement->capacite;
                $remplissage = $capacite > 0 ? min(100, round(($enLigne / $capacite) * 100)) : 0;

                $revenus = $evenement->tickets()->where('statut_paiement', 'payé')->sum('montant');

                if ($evenement->statut === 'terminé') {
                    $statusLabel = 'Terminé';
                    $statusClass = 'status-termine';
                    $filterKey = 'termines';
                } elseif ($evenement->statut === 'annulé') {
                    $statusLabel = 'Annulé';
                    $statusClass = 'badge bg-danger';
                    $filterKey = 'termines';
                } elseif ($evenement->statut === 'brouillon') {
                    $statusLabel = 'À venir';
                    $statusClass = 'status-a-venir';
                    $filterKey = 'a-venir';
                } elseif ($evenement->statut === 'publié') {
                    if ($isToday) {
                        $statusLabel = 'En cours';
                        $statusClass = 'status-en-cours';
                        $filterKey = 'en-cours';
                    } elseif ($isPast) {
                        $statusLabel = 'Terminé';
                        $statusClass = 'status-termine';
                        $filterKey = 'termines';
                    } else {
                        $statusLabel = 'À venir';
                        $statusClass = 'status-a-venir';
                        $filterKey = 'a-venir';
                    }
                } else {
                    $statusLabel = ucfirst($evenement->statut);
                    $statusClass = 'status-brouillon';
                    $filterKey = 'a-venir';
                }

                $progressColor = $remplissage >= 80 ? 'var(--vert)' : ($remplissage >= 50 ? 'var(--teal)' : 'var(--menthe)');
            @endphp
            <div class="panel-card event-card" data-filter="{{ $filterKey }}" data-title="{{ strtolower($evenement->titre . ' ' . ($evenement->categorie ?? '')) }}">
                <div class="panel-card-body py-3">
                    <!-- Top row: Title + Badge -->
                    <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-1">
                        <h5 class="fw-bold mb-0 me-2" style="font-size: 1.05rem; flex:1; min-width:0;">{{ $evenement->titre }}</h5>
                        <span class="status-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                        @if($evenement->statut === 'publié' || $evenement->statut === 'brouillon')
                            @if($evenement->billetteriePasOuverte())
                                <span class="badge ms-2" style="font-size:0.7rem; background:var(--gris-fonce);">Billetterie fermée</span>
                            @else
                                <span class="badge ms-2" style="font-size:0.7rem; background:var(--vert);">Ventes ouvertes</span>
                            @endif
                        @endif
                    </div>

                    <!-- Date + Location -->
                    <div class="text-muted mb-3" style="font-size: 0.88rem;">
                        <i class="bi bi-calendar3 me-1"></i>{{ $evenement->date_event->isoFormat('D MMM YYYY') }}
                        <span class="mx-2">·</span>
                        <i class="bi bi-geo-alt me-1"></i>{{ $evenement->lieu }}
                        @if($evenement->categorie)
                            <span class="mx-2">·</span>
                            <span class="badge" style="background: rgba(123,63,160,0.1); color: var(--violet); font-size: 0.75rem; border-radius: 12px;">
                                {{ ucfirst($evenement->categorie) }}
                            </span>
                        @endif
                    </div>

                    <!-- Sales progress + Revenues -->
                    <div class="row align-items-center g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span style="font-size: 0.85rem; font-weight: 600;">
                                    {{ $enLigne }} / {{ $capacite }} billets en ligne
                                    @if($physiques > 0)
                                        <span style="font-size: 0.72rem; font-weight: 500; color: var(--gris);">+ {{ $physiques }} physiques (hors capacité)</span>
                                    @endif
                                </span>
                                <span style="font-size: 0.85rem; font-weight: 700; color: {{ $progressColor }};">{{ $remplissage }}%</span>
                            </div>
                            <div class="progress-bar-custom">
                                <div class="progress-bar-fill" style="width: {{ $remplissage }}%; background: {{ $progressColor }};"></div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6 text-md-end">
                            <span style="font-size: 0.8rem; color: var(--gris);">Revenus encaissés</span>
                            <div class="fw-bold" style="font-size: 1rem; color: var(--vert);">
                                {{ number_format($revenus, 0, ',', ' ') }} FCFA
                            </div>
                        </div>
                    </div>

                    @if($suppressionBloquee)
                        <div class="alert alert-warning py-2 px-3 small mb-3" role="alert">
                            L’annulation est bloquée car des billets payants ont déjà été vendus.
                            <button type="button" class="alert-link btn btn-link p-0 align-baseline" onclick='contacterAssistanceAnnulation({{ $evenement->id }}, @js($evenement->titre))'>Contacter l’équipe PaxEvent</button>.
                        </div>
                    @endif

                    <!-- Action buttons -->
                    <div class="d-flex flex-wrap justify-content-end align-items-center gap-2">
                        <a href="{{ route('admin.evenements.show', $evenement->id) }}#coparrainage" class="btn btn-sm {{ $evenement->co_parrainage_actif ? 'text-white' : '' }}" style="border-radius: 6px; {{ $evenement->co_parrainage_actif ? 'background:var(--violet);border:none;' : 'border:1px solid var(--violet);color:var(--violet);background:transparent;' }}" title="Gérer le co-parrainage">
                            <i class="bi bi-share"></i> <span class="d-none d-sm-inline">{{ $evenement->co_parrainage_actif ? 'Co-parrainage actif' : 'Co-parrainage' }}</span>
                        </a>
                        @if($evenement->statut === 'publié' || $evenement->statut === 'brouillon')
                            <form action="{{ route('admin.evenements.billetterie', $evenement->id) }}" method="POST" class="d-inline">
                                @csrf
                                <input type="hidden" name="action" value="{{ $evenement->billetteriePasOuverte() ? 'ouvrir' : 'fermer' }}">
                                <button type="submit" class="btn btn-sm" style="border-radius: 6px; {{ $evenement->billetteriePasOuverte() ? 'background:var(--vert);color:#fff;border:none;' : 'border:1px solid var(--gris-fonce);color:var(--gris-fonce);background:transparent;' }}" title="{{ $evenement->billetteriePasOuverte() ? 'Ouvrir la billetterie' : 'Fermer la billetterie' }}">
                                    <i class="bi {{ $evenement->billetteriePasOuverte() ? 'bi-unlock' : 'bi-lock' }}"></i>
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('admin.evenements.show', $evenement->id) }}" class="btn btn-sm btn-secondary-custom" style="border-radius: 6px;" title="Voir">
                            <i class="bi bi-eye"></i>
                        </a>
                        @unless($suppressionBloquee)
                            <form action="{{ route('admin.evenements.destroy', $evenement->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Supprimer cet événement ? Cette action est irréversible.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm" style="border-radius: 6px; border: 1px solid var(--danger); color: var(--danger); background: transparent;" title="Supprimer">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        @endunless
                        <a href="{{ route('admin.evenements.edit', $evenement->id) }}" class="btn btn-sm btn-secondary-custom" style="border-radius: 6px;" title="Modifier">
                            <i class="bi bi-pencil"></i>
                        </a>
                        @if($evenement->statut === 'publié')
                            <a href="{{ route('scan.index') }}" class="btn btn-sm" style="border-radius: 6px; background: var(--vert); color: #fff; border: none;">
                                <i class="bi bi-qr-code-scan me-1"></i>Scan
                            </a>
                        @elseif($evenement->statut === 'brouillon' || $evenement->statut === 'publié' && !$isPast)
                            @unless($suppressionBloquee)
                                <form action="{{ route('admin.evenements.destroy', $evenement->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Annuler cet événement ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm" style="border-radius: 6px; border: 1px solid var(--danger); color: var(--danger); background: transparent;">
                                        <i class="bi bi-x-circle me-1"></i>Annuler
                                    </button>
                                </form>
                            @endunless
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="panel-card text-center py-5">
                <i class="bi bi-calendar-x d-block mb-3" style="font-size: 3rem; color: var(--gris);"></i>
                <h5 class="text-muted">Aucun événement</h5>
                <p class="text-muted">Commencez par créer votre premier événement.</p>
                <a href="{{ route('admin.evenements.create') }}" class="btn btn-primary-custom" style="border-radius: 8px;">
                    <i class="bi bi-plus-lg me-1"></i> Créer un événement
                </a>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    @if($evenements->hasPages())
        <div class="d-flex justify-content-center mt-4">
            {{ $evenements->links() }}
        </div>
    @endif
</div>
@endsection

@section('scripts')
<script>
// Annulation bloquée : ouvre la demande interne à l'équipe PaxEvent
// (avec l'événement et un message pré-remplis) au lieu de la page de contact publique.
window.contacterAssistanceAnnulation = function (evenementId, titre) {
    if (typeof window.openDemande !== 'function') return;
    const nom = titre ? '« ' + titre + ' »' : 'mon événement';
    window.openDemande(
        'probleme_technique',
        evenementId,
        'Bonjour, je souhaite annuler l’événement ' + nom + ', mais l’annulation est bloquée car des billets payants ont déjà été vendus. Merci de m’indiquer la marche à suivre pour rembourser les acheteurs et clôturer l’événement.'
    );
};

document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const filterBtns = document.querySelectorAll('.filter-btn');
    const cards = document.querySelectorAll('.event-card');

    function filterEvents() {
        const query = searchInput.value.toLowerCase().trim();
        const activeFilter = document.querySelector('.filter-btn.active').dataset.filter;

        cards.forEach(card => {
            const title = card.dataset.title;
            const filter = card.dataset.filter;

            const matchesSearch = title.includes(query);
            const matchesFilter = activeFilter === 'all' || filter === activeFilter;

            card.style.display = (matchesSearch && matchesFilter) ? '' : 'none';
        });
    }

    searchInput.addEventListener('input', filterEvents);

    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            filterBtns.forEach(b => {
                b.classList.remove('active');
                b.style.background = 'var(--blanc)';
                b.style.color = 'var(--sombre)';
                b.style.borderColor = '#e2e0e4';
            });
            this.classList.add('active');
            this.style.background = 'var(--vert)';
            this.style.color = '#fff';
            this.style.borderColor = 'var(--vert)';
            filterEvents();
        });
    });
});
</script>
@endsection
