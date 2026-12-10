@extends('layouts.app')

@section('title', 'Vente physique - Billetterie')
@section('page-title', 'Vente physique')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Vente physique</li>
@endsection

@section('content')
<div class="page-content">
    <x-hero chip="Vente physique" icone="bi-ticket-perforated-fill"
        titre="Vente au guichet"
        texte="Tickets papier, scannés à l'entrée."
        :etapes="[
            ['val' => number_format($nbTickets - $nbAnnules, 0, ',', ' '), 'lib' => 'Tickets valides'],
            ['val' => number_format($nbScannes, 0, ',', ' '), 'lib' => 'Scannés'],
            ['val' => ($nbTickets - $nbAnnules > 0 ? round($nbScannes * 100 / ($nbTickets - $nbAnnules)) : 0).'%', 'lib' => 'Taux de scan', 'accent' => true],
        ]" />


    @if(session('success'))
    <div class="alert alert-success py-2 small">{{ session('success') }}</div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger py-2 small">{{ session('error') }}</div>
    @endif

    <!-- Mini-dashboard -->
    <div class="row row-cols-2 g-3 mb-4">
        <div class="col">
            <div class="metric-card" style="border-top-color: var(--orange);">
                <div class="metric-icon" style="background: rgba(241,159,29,0.1);"><i class="bi bi-cash-coin" style="color: var(--orange);"></i></div>
                <div class="metric-label">Valeur totale</div>
                <div class="metric-value" style="font-size:1.3rem;">{{ number_format($recettesPhysiques, 0, ',', ' ') }} F</div>
                <div class="metric-subtitle">Valeur faciale generee</div>
            </div>
        </div>
        <div class="col">
            <div class="metric-card" style="border-top-color: var(--gris);">
                <div class="metric-icon" style="background: rgba(152,145,155,0.1);"><i class="bi bi-percent" style="color: var(--gris);"></i></div>
                <div class="metric-label">Commission</div>
                <div class="metric-value" style="font-size:1.3rem;">{{ number_format($commissionTotale, 0, ',', ' ') }} F</div>
                <div class="metric-subtitle">Reglee avant generation / demande</div>
            </div>
        </div>
    </div>

    @if($lots->isEmpty())
    <div class="text-center py-5 text-muted">
        <i class="bi bi-ticket-perforated" style="font-size:3rem;"></i>
        <p class="mt-2">Aucun lot de tickets physiques pour le moment.</p>
        <p style="font-size:0.85rem;">Générez vos tickets vous-même, ou demandez-les à l'équipe PaxEvent.</p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ route('admin.lots-physiques.generer') }}" class="btn btn-sm text-white" style="background:var(--violet);border-radius:8px;font-weight:600;font-size:0.78rem;">
                <i class="bi bi-qr-code me-1"></i> Générer mes tickets
            </a>
            <a href="{{ route('admin.lots-physiques.demander') }}" class="btn btn-sm" style="background:var(--vert);color:#fff;border-radius:8px;font-weight:600;font-size:0.78rem;">
                <i class="bi bi-envelope me-1"></i> Demander des tickets
            </a>
        </div>
    </div>
    @else
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <strong><i class="bi bi-stack me-1"></i> Mes lots de tickets physiques</strong>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('admin.lots-physiques.generer') }}" class="btn btn-sm text-white" style="background:var(--violet);border-radius:8px;font-weight:600;font-size:0.78rem;">
                    <i class="bi bi-qr-code me-1"></i> Générer mes tickets
                </a>
                <a href="{{ route('admin.lots-physiques.demander') }}" class="btn btn-sm" style="background:var(--vert);color:#fff;border-radius:8px;font-weight:600;font-size:0.78rem;">
                    <i class="bi bi-envelope me-1"></i> Demander des tickets
                </a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Lot</th>
                        <th>Evenement</th>
                        <th>Tarif</th>
                        <th class="text-center">Tickets</th>
                        <th class="text-center">Annues</th>
                        <th class="text-center">Scannes</th>
                        <th>Statut</th>
                        <th class="text-center">Télechargements</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lots as $lot)
                    <tr>
                        <td class="ps-3 fw-medium">
                            {{ $lot->nom }}
                            @if($lot->auto_genere)<span class="badge" style="background:var(--violet-clair);font-size:.62rem;">AUTO</span>
                            @else<span class="badge" style="background:var(--violet-clair);font-size:.62rem;">DEMANDE</span>@endif
                        </td>
                        <td>
                            @if($lot->evenement)
                            <a href="{{ route('admin.evenements.show', $lot->evenement) }}" class="text-decoration-none">{{ $lot->evenement->titre }}</a>
                            @else
                            ---
                            @endif
                        </td>
                        <td>{{ $lot->tarif?->nom ?? '---' }}</td>
                        <td class="text-center">{{ $lot->nb_tickets }}</td>
                        <td class="text-center">
                            @if($lot->nb_annules > 0)<span class="badge bg-danger">{{ $lot->nb_annules }}</span>@else 0 @endif
                        </td>
                        <td class="text-center">
                            @if($lot->nb_scannes > 0)<span class="badge bg-success">{{ $lot->nb_scannes }}</span>@else 0 @endif
                        </td>
                        <td>
                            <span class="badge text-white" style="background:{{ $lot->statutCouleur() }};">{{ $lot->statutLibelle() }}</span>
                        </td>
                        <td class="text-center">{{ $lot->download_count }}/{{ config('app.max_downloads') }}</td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex gap-1 align-items-center">
                            @if($lot->statut === \App\Models\LotPhysique::STATUT_ATTENTE_PAIEMENT && $lot->reference_paiement)
                                <a href="{{ route('admin.lots-physiques.checkout', $lot->reference_paiement) }}" class="btn btn-sm text-white" style="background:var(--warning);">
                                    <i class="bi bi-credit-card"></i> Payer
                                </a>

                            @elseif($lot->estTransmis && $lot->nb_tickets - $lot->nb_annules > 0)
                                <a href="{{ route('admin.lots-physiques.download', $lot) }}" class="btn btn-sm text-white" style="background:var(--violet-clair);">
                                    <i class="bi bi-download"></i> Planche PDF
                                </a>
                                {{-- Sur une demande, le QR est positionné par le super admin : pas d'éditeur ici --}}
                                @unless($lot->estUneDemande())
                                <a href="{{ route('admin.lots-physiques.template', $lot) }}" class="btn btn-sm btn-outline-primary" title="Configurer le template du ticket">
                                    <i class="bi bi-image"></i>
                                </a>
                                @endunless
                            @else
                                <span class="text-muted" style="font-size:0.78rem;">
                                    @if($lot->estTransmis) Aucun ticket valide @else En attente de transmission @endif
                                </span>
                            @endif
                            @if($lot->nb_scannes == 0 && !($lot->estUneDemande() && $lot->statut !== \App\Models\LotPhysique::STATUT_ATTENTE_PAIEMENT))
                            <form action="{{ route('admin.lots-physiques.destroy', $lot) }}"
                                  method="POST" class="d-inline"
                                  onsubmit="return confirm('Supprimer ce lot et ses tickets définitivement ?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Supprimer">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">
            {{ $lots->links() }}
        </div>
    </div>
    @endif

    <div class="alert alert-light border mt-3 py-2 small text-muted">
        <i class="bi bi-info-circle me-1"></i>
        Comptés dans la capacité de l'événement, scannables à l'entrée comme les tickets en ligne.
    </div>
</div>

<!-- Modal de résultat : succès (téléchargement) / échec / attente -->
<div class="modal fade" id="modalResultat" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center" style="border:none;border-radius:16px;">
            <div class="modal-body p-4">
                <div id="iconeResultat" class="mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:64px;height:64px;border-radius:50%;font-size:1.8rem;background:rgba(25,135,84,.12);color:var(--vert);">
                    <i class="bi bi-check-lg"></i>
                </div>
                <h5 class="fw-bold mb-2" id="titreResultat"></h5>
                <p class="text-muted small mb-3" id="texteResultat"></p>
                <div id="listeTelecharges" class="text-start mb-3"></div>
                <button type="button" class="btn btn-sm text-white px-4" style="background:var(--violet);border-radius:8px;font-weight:600;" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function afficherResultat(cfg) {
    const icone = document.getElementById('iconeResultat');
    icone.innerHTML = cfg.icone;
    icone.style.background = cfg.fond;
    icone.style.color = cfg.couleur;
    document.getElementById('titreResultat').textContent = cfg.titre;
    document.getElementById('texteResultat').textContent = cfg.texte;

    const liste = document.getElementById('listeTelecharges');
    liste.innerHTML = '';
    (cfg.lots || []).forEach(lot => {
        liste.insertAdjacentHTML('beforeend',
            '<div class="d-flex justify-content-between align-items-center py-1 border-bottom">' +
            '<span class="small"><strong>' + lot.quantite + '</strong>&nbsp;&times;&nbsp;' + escapeHtml(lot.nom) + '</span>' +
            (lot.telecharger
                ? '<a href="' + lot.telecharger + '" class="btn btn-sm text-white" style="background:var(--violet);border-radius:8px;"><i class="bi bi-download"></i> Planche PDF</a>'
                : '') +
            '</div>');
    });
    new bootstrap.Modal(document.getElementById('modalResultat')).show();
}

const resultatSucces = @json(session('qr_succes'));
const resultatEchec = @json(session('qr_echec'));
const resultatAttente = @json(session('qr_attente'));

if (resultatSucces) afficherResultat({
    icone: '<i class="bi bi-check-lg"></i>', fond: 'rgba(25,135,84,.12)', couleur: '#198754',
    titre: 'Vos tickets sont prêts !',
    texte: 'Téléchargez vos planches ci-dessous. Un email de confirmation vous a également été envoyé.',
    lots: resultatSucces.lots,
});
if (resultatEchec) afficherResultat({
    icone: '<i class="bi bi-x-lg"></i>', fond: 'rgba(220,53,69,.12)', couleur: '#dc3545',
    titre: 'Paiement non abouti',
    texte: resultatEchec,
});
if (resultatAttente) afficherResultat({
    icone: '<i class="bi bi-hourglass-split"></i>', fond: 'rgba(255,193,7,.18)', couleur: '#b7791f',
    titre: 'Vérification en cours',
    texte: resultatAttente,
});

function escapeHtml(s) {
    const d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
}
</script>
@endsection
