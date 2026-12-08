@extends('layouts.app')

@section('title', 'Codes Promo - PaxEvent')

@section('page-title', 'Codes Promo')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Tableau de bord</a></li>
    <li class="breadcrumb-item active" aria-current="page">Codes Promo</li>
@endsection

@section('topbar-actions')
    <div class="d-flex gap-2">
        <a href="{{ route('admin.codes-promos.export', ['evenement_id' => $selectedEvent]) }}" class="btn btn-secondary-custom btn-sm" style="border-radius: 6px;">
            <i class="bi bi-download me-1"></i> <span class="btn-text">Exporter</span>
        </a>
        <a href="{{ route('admin.codes-promos.create', array_filter(['evenement_id' => $selectedEvent])) }}" class="btn btn-sm btn-generer-promo" style="background:var(--violet-clair);color:#fff;border-radius:6px;">
            <i class="bi bi-plus-lg me-1"></i> <span class="btn-text">Générer code promo</span>
        </a>
    </div>
@endsection

@section('content')
<div class="page-content">
    <x-hero chip="Codes promo" icone="bi-tag"
        titre="Vos codes promo"
        texte="Une réduction sur le tarif choisi."
        :etapes="[
            ['val' => number_format($stats['total'], 0, ',', ' '), 'lib' => 'Codes'],
            ['val' => number_format($stats['actifs'], 0, ',', ' '), 'lib' => 'Disponibles'],
            ['val' => number_format($stats['utilises'], 0, ',', ' '), 'lib' => 'Utilisés'],
            ['val' => number_format($stats['reduction_totale'], 0, ',', ' ').' F', 'lib' => 'Offerts', 'accent' => true],
        ]" />


    {{-- Filters --}}
    <div class="panel-card mb-4">
        <div class="panel-card-body py-3">
            <form action="{{ route('admin.codes-promos.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label fw-semibold" style="font-size: 0.78rem;">Rechercher un code</label>
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Ex: PROMO-..." value="{{ $q }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label fw-semibold" style="font-size: 0.78rem;">Événement</label>
                    <select name="evenement_id" class="form-select form-select-sm">
                        <option value="">Tous</option>
                        @foreach($evenements as $event)
                            <option value="{{ $event->id }}" {{ $selectedEvent == $event->id ? 'selected' : '' }}>
                                {{ Str::limit($event->titre, 30) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label fw-semibold" style="font-size: 0.78rem;">Statut</label>
                    <select name="statut" class="form-select form-select-sm">
                        <option value="">Tous</option>
                        <option value="disponible" {{ $statut === 'disponible' ? 'selected' : '' }}>Disponibles</option>
                        <option value="utilise" {{ $statut === 'utilise' ? 'selected' : '' }}>Utilisés</option>
                        <option value="expire" {{ $statut === 'expire' ? 'selected' : '' }}>Expirés</option>
                        <option value="inactif" {{ $statut === 'inactif' ? 'selected' : '' }}>Inactifs</option>
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <button type="submit" class="btn btn-vert btn-sm w-100">
                        <i class="bi bi-funnel me-1"></i> Filtrer
                    </button>
                </div>
                <div class="col-12 col-md-2">
                    <a href="{{ route('admin.codes-promos.index') }}" class="btn btn-secondary-custom btn-sm w-100" style="border-radius: 6px;">
                        <i class="bi bi-arrow-clockwise me-1"></i> Réinitialiser
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="panel-card">
        <div class="panel-card-header">
            <h5><i class="bi bi-tags me-2" style="color: var(--violet);"></i>Liste des codes promo</h5>
            <span class="text-muted" style="font-size: 0.78rem;">{{ $codesPromos->total() }} code{{ $codesPromos->total() > 1 ? 's' : '' }}</span>
        </div>
        <div class="panel-card-body p-0">
            @if($codesPromos->count() > 0)
                <div class="table-responsive">
                    <table class="table custom-table mb-0">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Événement</th>
                                <th>Tarif lié</th>
                                <th>Réduction</th>
                                <th>Utilisations</th>
                                <th>Expiration</th>
                                <th>Statut</th>
                                <th>Créé le</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($codesPromos as $code)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <code class="fw-bold" style="font-size: 0.85rem; word-break: break-all;">{{ $code->code }}</code>
                                            <button type="button" class="btn btn-sm p-0 border-0 bg-transparent" onclick="copyToClipboard('{{ $code->code }}')" title="Copier">
                                                <i class="bi bi-clipboard" style="font-size: 0.85rem; color: var(--gris);"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-size: 0.82rem;">{{ Str::limit($code->evenement->titre, 30) }}</div>
                                    </td>
                                    <td>
                                        @if($code->tarif)
                                            <span class="badge" style="background: var(--blanc-casse); color: var(--sombre); font-weight: 500;">{{ $code->tarif->getLabel() }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($code->type_reduction === 'pourcentage')
                                            <span class="badge" style="background: rgba(123,63,160,0.12); color: var(--violet); font-weight: 600;">-{{ $code->valeur_reduction }}%</span>
                                        @else
                                            <span class="badge" style="background: rgba(123,63,160,0.12); color: var(--violet); font-weight: 600;">-{{ number_format($code->valeur_reduction, 0, ',', ' ') }} F</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-bold" style="font-size: 0.85rem;">{{ $code->nb_utilisations }}</span>
                                            <div class="progress-bar-custom" style="width: 50px;">
                                                @php
                                                    $pct = $code->max_utilisations > 0 
                                                        ? min(100, ($code->nb_utilisations / $code->max_utilisations) * 100) 
                                                        : 0;
                                                @endphp
                                                <div class="progress-bar-fill" style="width: {{ $pct }}%; background: {{ $pct >= 100 ? 'var(--danger)' : 'var(--vert)' }};"></div>
                                            </div>
                                            <span class="text-muted" style="font-size: 0.72rem;">/ {{ $code->max_utilisations ?? '∞' }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        @if($code->date_expiration)
                                            <span style="font-size: 0.82rem;">{{ $code->date_expiration->format('d/m/Y') }}</span>
                                            @if($code->date_expiration->isPast() && $code->nb_utilisations == 0)
                                                <br><span class="text-danger" style="font-size: 0.7rem;">Expiré</span>
                                            @endif
                                        @else
                                            <span class="text-muted" style="font-size: 0.82rem;">Illimité</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($code->nb_utilisations > 0)
                                            <span class="badge" style="background: rgba(66,140,121,0.12); color: var(--teal); font-size: 0.68rem;">Utilisé</span>
                                        @elseif(!$code->actif)
                                            <span class="badge" style="background: rgba(152,145,155,0.15); color: var(--gris); font-size: 0.68rem;">Inactif</span>
                                        @elseif($code->date_expiration && $code->date_expiration->isPast())
                                            <span class="badge" style="background: rgba(231,76,60,0.12); color: var(--danger); font-size: 0.68rem;">Expiré</span>
                                        @else
                                            <span class="badge" style="background: rgba(18,151,110,0.12); color: var(--vert); font-size: 0.68rem;">Disponible</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div style="font-size: 0.82rem;">{{ $code->created_at->format('d/m/Y') }}</div>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm" style="border-radius: 6px; padding: 0.25rem 0.5rem; border: 1px solid var(--danger); color: var(--danger); background: transparent;" onclick="confirmDelete({{ $code->id }}, '{{ $code->code }}')" title="Supprimer">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-3">
                    {{ $codesPromos->appends(['q' => $q, 'evenement_id' => $selectedEvent, 'statut' => $statut])->links() }}
                </div>
            @else
                <div class="text-center py-5">
                    <i class="bi bi-tags" style="font-size: 3rem; color: var(--gris); opacity: 0.3;"></i>
                    <p class="text-muted mt-3 mb-0">Aucun code promo trouvé.</p>
                    <a href="{{ route('admin.codes-promos.create') }}" class="btn btn-sm mt-2" style="background:var(--violet-clair);color:#fff;border-radius:8px;">
                        <i class="bi bi-plus-lg me-1"></i> Générer votre premier code
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Modal Suppression --}}
<div class="modal fade" id="modalDelete" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content" style="border-radius: 12px; border: none;">
            <div class="modal-body p-4 text-center">
                <i class="bi bi-trash" style="font-size: 2.5rem; color: var(--danger);"></i>
                <h5 class="mt-3 mb-1">Supprimer ce code ?</h5>
                <p class="text-muted mb-4" style="font-size: 0.88rem;">Le code <strong id="deleteCodeName"></strong> sera supprimé définitivement.</p>
                <form id="deleteForm" method="POST">
                    @csrf
                    @method('DELETE')
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-secondary-custom" data-bs-dismiss="modal" style="border-radius: 8px;">Annuler</button>
                        <button type="submit" class="btn btn-outline-rouge" style="border-radius: 8px;">Supprimer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function copyToClipboard(code) {
    navigator.clipboard.writeText(code).then(() => {
        alert('Code copié : ' + code);
    });
}

function confirmDelete(id, code) {
    document.getElementById('deleteCodeName').textContent = code;
    document.getElementById('deleteForm').action = '/admin/codes-promos/' + id;
    new bootstrap.Modal(document.getElementById('modalDelete')).show();
}
</script>
@endsection
