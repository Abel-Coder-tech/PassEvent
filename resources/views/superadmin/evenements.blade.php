@extends('superadmin.layouts.master')

@section('title', 'Événements - Super Admin')
@section('page-title', 'Evenements')

@push('styles')
<style>
    .sa-actions-pill {
        display: inline-block;
        padding: 0.25rem 0.85rem;
        border-radius: 999px;
        background: var(--sa-primary);
        color: #fff;
        font-size: 0.72rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .sa-actions-trigger {
        padding: 0;
        border: 0;
        background: transparent;
        color: var(--sa-primary);
        font-size: 1.05rem;
        line-height: 1;
        cursor: pointer;
    }
    .sa-actions-trigger:hover { color: #5a35a0; }
    .sa-actions-menu {
        position: fixed;
        inset: auto;
        z-index: 2000;
        display: none;
        min-width: 220px;
        margin: 0;
        padding: 0;
        border: 1px solid #e6e6e6;
        border-radius: 10px;
        box-shadow: 0 8px 24px rgba(33, 28, 49, 0.14);
        background: #fff;
    }
    .sa-actions-menu.show { display: block; }
    .sa-actions-menu form { margin: 0; }
    .sa-action-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        width: 100%;
        padding: 0.72rem 1rem;
        border: 0;
        border-top: 1px solid var(--sa-border);
        background: transparent;
        color: #211c31;
        font-size: 0.85rem;
        font-weight: 500;
        text-align: left;
        text-decoration: none;
        cursor: pointer;
    }
    .sa-action-item:first-child { border-top: 0; }
    .sa-action-item:hover { background: #faf8fc; color: #211c31; }
    .sa-action-item i {
        width: 1.1rem;
        flex-shrink: 0;
        text-align: center;
        color: var(--sa-primary);
    }
    .sa-action-item.is-success, .sa-action-item.is-success i { color: var(--sa-success); }
    .sa-action-item.is-warning i { color: #d68910; }
    .sa-action-item.is-danger, .sa-action-item.is-danger i { color: var(--sa-danger); }
</style>
@endpush

@section('content')
<div class="sa-card">
    <div class="sa-card-header">
        <div class="d-flex align-items-center justify-content-between w-100 flex-wrap gap-2">
            <span class="d-flex align-items-center gap-2">
                <i class="bi bi-calendar-event-fill" style="color: var(--sa-primary);"></i>
                Tous les evenements
                <span class="text-muted" style="font-size:0.8rem;">{{ $evenements->total() }} total</span>
            </span>

            <form method="GET" action="{{ route('superadmin.evenements') }}" id="formFiltreEvenements" class="d-flex align-items-center gap-2 flex-wrap">
                <div class="position-relative" style="width:260px;height:34px;">
                    <i class="bi bi-search position-absolute top-50 translate-middle-y" style="left:12px;color:#6c757d;line-height:1;pointer-events:none;"></i>
                    <input type="text" name="q" id="rechercheEvenements" class="sa-form-control py-0 ps-4" style="height:34px;"
                           placeholder="Rechercher un événement" value="{{ $q }}" autocomplete="off">
                </div>
                <select name="organisateur" id="organisateurEvenements" class="sa-form-control py-0" style="height:34px;width:220px;"
                        aria-label="Filtrer par organisateur">
                    <option value="">Tous les organisateurs</option>
                    @foreach($organisateurs as $org)
                        <option value="{{ $org->id }}" @selected((string) $organisateur === (string) $org->id)>{{ trim(($org->prenom ?? '').' '.($org->nom ?? '')) ?: $org->email }}</option>
                    @endforeach
                </select>
                @if($q !== '' || $organisateur !== '')
                    <a href="{{ route('superadmin.evenements') }}" class="sa-btn sa-btn-outline sa-btn-sm">
                        <i class="bi bi-x-circle me-1"></i>Réinitialiser
                    </a>
                @endif
            </form>
        </div>
    </div>
    <div class="sa-card-body p-0">
        <table class="sa-table">
            <thead>
                <tr>
                    <th>Evenement</th>
                    <th>Organisateur</th>
                    <th>Statut</th>
                    <th>Places vendues</th>
                    <th>Recettes</th>
                    <th>Date</th>
                    <th class="text-center"><span class="sa-actions-pill">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach($evenements as $ev)
                <tr style="cursor:pointer;" onclick="window.location='{{ route('superadmin.evenements.voir', $ev) }}'" title="Cliquer pour consulter les activités de l'événement">
                    <td><strong><a href="{{ route('superadmin.evenements.voir', $ev) }}" class="text-decoration-none" style="color: var(--sa-primary);" onclick="event.stopPropagation();">{{ $ev->titre }}</a></strong></td>
                    <td>{{ $ev->user->nom ?? '-' }}</td>
                    <td>
                        @php $statut = $ev->statutEffectif(); @endphp
                        @if($statut === 'passé') <span class="sa-badge sa-badge-passed">Passé</span>
                        @elseif($statut === 'publié') <span class="sa-badge sa-badge-success">Publie</span>
                        @elseif($statut === 'brouillon') <span class="sa-badge sa-badge-secondary">Brouillon</span>
                        @elseif($statut === 'annulé') <span class="sa-badge sa-badge-danger">Annule</span>
                        @else <span class="sa-badge sa-badge-warning">{{ $statut }}</span>
                        @endif
                    </td>
                    <td>{{ $ev->tickets_vendus ?? 0 }} / {{ $ev->capacite }}</td>
                    <td>{{ number_format($ev->recettes ?? 0, 0, ',', ' ') }} F</td>
                    <td style="font-size:0.75rem;">{{ $ev->date_event->isoFormat('D MMM YYYY') }}</td>
                    <td class="text-center" style="width:1%;">
                        <button type="button" class="sa-actions-trigger" data-actions="{{ $ev->id }}"
                                title="Actions sur l’événement" aria-label="Actions sur l’événement {{ $ev->titre }}"
                                aria-haspopup="menu" aria-expanded="false">
                            <i class="bi bi-gear-fill" aria-hidden="true"></i>
                        </button>

                        {{-- Liste d'actions : juste sous l'icône, centrée sur elle --}}
                        <div class="dropdown-menu sa-actions-menu" id="actionsEvenement{{ $ev->id }}" data-actions="{{ $ev->id }}">
                            <a href="{{ route('superadmin.evenements.voir', $ev) }}" class="sa-action-item">
                                <i class="bi bi-eye" aria-hidden="true"></i><span>Voir les activités</span>
                            </a>

                            @if($ev->statut !== 'publié')
                                <form action="{{ route('superadmin.evenements.mettre-en-avant', $ev) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="sa-action-item is-success">
                                        <i class="bi bi-check-lg" aria-hidden="true"></i><span>Publier</span>
                                    </button>
                                </form>
                            @endif

                            @if($ev->statut === 'publié' && $ev->date_event >= now())
                                <form action="{{ route('superadmin.evenements.a-la-une', $ev) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="sa-action-item is-warning">
                                        <i class="bi bi-{{ $ev->a_la_une ? 'star-fill' : 'star' }}" aria-hidden="true"></i>
                                        <span>{{ $ev->a_la_une ? 'Retirer de la une' : 'Mettre à la une' }}</span>
                                    </button>
                                </form>
                            @endif

                            @if($ev->statut === 'publié')
                                <form action="{{ route('superadmin.evenements.masquer', $ev) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="sa-action-item">
                                        <i class="bi bi-eye-slash" aria-hidden="true"></i><span>Masquer</span>
                                    </button>
                                </form>
                            @endif

                            @if($ev->statut !== 'annulé')
                                <form action="{{ route('superadmin.evenements.suspendre', $ev) }}" method="POST"
                                      onsubmit='return confirm(@js("Suspendre « ".$ev->titre." » ?"))'>
                                    @csrf
                                    <button type="submit" class="sa-action-item is-danger">
                                        <i class="bi bi-pause-fill" aria-hidden="true"></i><span>Suspendre</span>
                                    </button>
                                </form>
                            @endif

                            <form action="{{ route('superadmin.evenements.supprimer', $ev) }}" method="POST"
                                  onsubmit='return confirm(@js("Supprimer définitivement « ".$ev->titre." » ? Cette action est irréversible."))'>
                                @csrf @method('DELETE')
                                <button type="submit" class="sa-action-item is-danger">
                                    <i class="bi bi-trash-fill" aria-hidden="true"></i><span>Supprimer</span>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3 d-flex justify-content-center">{{ $evenements->links() }}</div>
@endsection

@push('scripts')
<script>
(function () {
    const menus = document.querySelectorAll('.sa-actions-menu');

    function fermerTous(sauf) {
        menus.forEach(function (menu) {
            if (menu === sauf) return;
            menu.classList.remove('show');
            const bouton = document.querySelector('[data-actions="' + menu.dataset.actions + '"]:not(.sa-actions-menu)');
            if (bouton) bouton.setAttribute('aria-expanded', 'false');
        });
    }

    // Place la liste juste sous la roue dentée, centrée horizontalement sur elle.
    function placer(menu, bouton) {
        const rect = bouton.getBoundingClientRect();
        const largeur = menu.offsetWidth;
        const hauteur = menu.offsetHeight;

        let gauche = rect.left + rect.width / 2 - largeur / 2;
        gauche = Math.max(8, Math.min(gauche, window.innerWidth - largeur - 8));

        let haut = rect.bottom + 6;
        if (haut + hauteur > window.innerHeight - 8) {
            haut = Math.max(8, rect.top - hauteur - 6);
        }

        menu.style.left = gauche + 'px';
        menu.style.top = haut + 'px';
    }

    document.querySelectorAll('.sa-actions-trigger').forEach(function (bouton) {
        bouton.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation(); // empêche la ligne de naviguer vers la fiche
            const menu = document.getElementById('actionsEvenement' + bouton.dataset.actions);
            const dejaOuvert = menu.classList.contains('show');
            fermerTous();
            if (dejaOuvert) return;
            menu.classList.add('show');
            bouton.setAttribute('aria-expanded', 'true');
            placer(menu, bouton);
        });
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.sa-actions-menu') && !e.target.closest('.sa-actions-trigger')) {
            fermerTous();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') fermerTous();
    });

    function repositionner() {
        menus.forEach(function (menu) {
            if (!menu.classList.contains('show')) return;
            const bouton = document.querySelector('.sa-actions-trigger[data-actions="' + menu.dataset.actions + '"]');
            if (bouton) placer(menu, bouton);
        });
    }
    window.addEventListener('resize', repositionner);
    window.addEventListener('scroll', repositionner, true);
})();

// Recherche automatique des événements à la saisie, sans bouton « Filtrer ».
(function () {
    const form = document.getElementById('formFiltreEvenements');
    const recherche = document.getElementById('rechercheEvenements');
    const organisateur = document.getElementById('organisateurEvenements');
    if (!form) return;

    let delai;

    function soumettre() {
        if (recherche) {
            sessionStorage.setItem('pax-focus-recherche-evenements', '1');
        }
        form.submit();
    }

    if (recherche) {
        recherche.addEventListener('input', function () {
            clearTimeout(delai);
            delai = setTimeout(soumettre, 350);
        });
    }

    if (organisateur) {
        organisateur.addEventListener('change', function () {
            clearTimeout(delai);
            soumettre();
        });
    }

    // Après le rechargement, on rend le focus au champ de recherche.
    document.addEventListener('DOMContentLoaded', function () {
        if (recherche && sessionStorage.getItem('pax-focus-recherche-evenements') === '1') {
            sessionStorage.removeItem('pax-focus-recherche-evenements');
            recherche.focus();
            const fin = recherche.value.length;
            recherche.setSelectionRange(fin, fin);
        }
    });
})();
</script>
@endpush
